<?php

/**
 * Creates every table a new mod starts with, the default profile and the connectors a new install offers.
 *
 * Never change this file once a player may have run it. Add the next numbered file instead.
 */
declare(strict_types=1);

namespace Mod\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version00000000000001 extends AbstractMigration {
    /** Describes the migration in Doctrine's output. */
    public function getDescription(): string {
        return 'Creates the starting tables.';
    }

    /** Creates the tables, then the rows the dashboard needs to be usable at once. */
    public function up(Schema $schema): void {
        // Who can speak and how. Settings hold every other choice, for one NPC, one profile or everyone.
        $this->addSql("CREATE TABLE profiles (
            id SERIAL PRIMARY KEY,
            name TEXT NOT NULL UNIQUE,
            description TEXT NOT NULL DEFAULT '',
            is_default BOOLEAN NOT NULL DEFAULT FALSE)");
        $this->addSql('CREATE UNIQUE INDEX profiles_one_default ON profiles (is_default) WHERE is_default');
        $this->addSql("CREATE TABLE npcs (
            id SERIAL PRIMARY KEY,
            game_key TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            profile_id INTEGER REFERENCES profiles (id) ON DELETE SET NULL,
            biography TEXT NOT NULL DEFAULT '',
            personality TEXT NOT NULL DEFAULT '',
            last_seen_at TIMESTAMPTZ NOT NULL DEFAULT now())");
        $this->addSql('CREATE TABLE npc_portraits (
            npc_id INTEGER PRIMARY KEY REFERENCES npcs (id) ON DELETE CASCADE,
            content_type TEXT NOT NULL,
            image BYTEA NOT NULL)');
        $this->addSql("CREATE TABLE connectors (
            id SERIAL PRIMARY KEY,
            kind TEXT NOT NULL CHECK (kind IN ('llm', 'tts', 'stt')),
            name TEXT NOT NULL,
            driver TEXT NOT NULL,
            url TEXT NOT NULL DEFAULT '',
            model TEXT NOT NULL DEFAULT '',
            api_key TEXT NOT NULL DEFAULT '',
            voice TEXT NOT NULL DEFAULT '',
            UNIQUE (kind, name))");
        $this->addSql("CREATE TABLE settings (
            scope TEXT NOT NULL CHECK (scope IN ('global', 'profile', 'npc')),
            scope_id INTEGER NOT NULL DEFAULT 0,
            name TEXT NOT NULL,
            value JSONB NOT NULL,
            PRIMARY KEY (scope, scope_id, name))");

        // One dialogue: a load of the game, the NPCs spoken to in it, their requests and the lines to deliver.
        $this->addSql('CREATE TABLE sessions (
            session_id TEXT PRIMARY KEY,
            player_name TEXT NOT NULL,
            started_at TIMESTAMPTZ NOT NULL DEFAULT now())');
        $this->addSql('CREATE TABLE conversations (
            session_id TEXT NOT NULL REFERENCES sessions (session_id) ON DELETE CASCADE,
            npc_id INTEGER NOT NULL REFERENCES npcs (id) ON DELETE CASCADE,
            generation INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (session_id, npc_id))');
        $this->addSql("CREATE TABLE dialogue_requests (
            request_id TEXT PRIMARY KEY,
            session_id TEXT NOT NULL REFERENCES sessions (session_id) ON DELETE CASCADE,
            npc_id INTEGER NOT NULL REFERENCES npcs (id) ON DELETE CASCADE,
            chain_id TEXT NOT NULL,
            generation INTEGER NOT NULL,
            input_mode TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'accepted' CHECK (status IN ('accepted', 'done', 'failed', 'cancelled')),
            error_code TEXT,
            created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            finished_at TIMESTAMPTZ)");
        $this->addSql('CREATE INDEX dialogue_requests_session ON dialogue_requests (session_id, npc_id)');
        $this->addSql("CREATE TABLE messages (
            id BIGSERIAL PRIMARY KEY,
            request_id TEXT NOT NULL REFERENCES dialogue_requests (request_id) ON DELETE CASCADE,
            segment_index INTEGER NOT NULL,
            segment_count INTEGER,
            text TEXT NOT NULL,
            audio BYTEA,
            actions JSONB NOT NULL DEFAULT '[]',
            error_code TEXT,
            status TEXT NOT NULL DEFAULT 'ready' CHECK (status IN ('ready', 'delivered', 'cancelled', 'expired')),
            spoken_status TEXT CHECK (spoken_status IN ('started', 'finished', 'interrupted', 'skipped')),
            created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            UNIQUE (request_id, segment_index))");
        $this->addSql("CREATE INDEX messages_ready ON messages (created_at) WHERE status = 'ready'");

        // What characters remember: lines the player heard or said, events, and summaries of older lines.
        $this->addSql("CREATE TABLE history (
            id BIGSERIAL PRIMARY KEY,
            session_id TEXT NOT NULL,
            npc_id INTEGER REFERENCES npcs (id) ON DELETE CASCADE,
            player_name TEXT NOT NULL,
            speaker TEXT NOT NULL CHECK (speaker IN ('player', 'npc', 'event')),
            speaker_name TEXT NOT NULL,
            text TEXT NOT NULL,
            game_time BIGINT,
            message_id BIGINT UNIQUE,
            rolled_back BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMPTZ NOT NULL DEFAULT now())");
        $this->addSql('CREATE INDEX history_recent ON history (player_name, npc_id, id DESC) WHERE NOT rolled_back');
        $this->addSql('CREATE TABLE memories (
            id BIGSERIAL PRIMARY KEY,
            npc_id INTEGER NOT NULL REFERENCES npcs (id) ON DELETE CASCADE,
            player_name TEXT NOT NULL,
            text TEXT NOT NULL,
            game_time BIGINT,
            last_history_id BIGINT NOT NULL,
            rolled_back BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            UNIQUE (npc_id, player_name, last_history_id))');

        // Plugins, background jobs and the record of calls to AI services (never their content).
        $this->addSql("CREATE TABLE plugins (
            plugin_id TEXT PRIMARY KEY,
            enabled BOOLEAN NOT NULL DEFAULT FALSE,
            failures INTEGER NOT NULL DEFAULT 0,
            disabled_reason TEXT NOT NULL DEFAULT '')");
        $this->addSql('CREATE TABLE plugin_data (
            plugin_id TEXT NOT NULL REFERENCES plugins (plugin_id) ON DELETE CASCADE,
            name TEXT NOT NULL,
            value JSONB NOT NULL,
            PRIMARY KEY (plugin_id, name))');
        $this->addSql('CREATE TABLE plugin_events (
            id BIGSERIAL PRIMARY KEY,
            plugin_id TEXT NOT NULL REFERENCES plugins (plugin_id) ON DELETE CASCADE,
            hook TEXT NOT NULL,
            payload JSONB NOT NULL,
            attempts INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMPTZ NOT NULL DEFAULT now())');
        $this->addSql('CREATE TABLE worker_runs (
            worker TEXT PRIMARY KEY,
            status TEXT NOT NULL,
            units INTEGER NOT NULL,
            duration_ms INTEGER NOT NULL,
            detail TEXT NOT NULL,
            finished_at TIMESTAMPTZ NOT NULL DEFAULT now())');
        $this->addSql('CREATE TABLE connector_calls (
            id BIGSERIAL PRIMARY KEY,
            kind TEXT NOT NULL,
            connector_name TEXT NOT NULL,
            request_id TEXT,
            ok BOOLEAN NOT NULL,
            duration_ms INTEGER NOT NULL,
            detail TEXT NOT NULL,
            created_at TIMESTAMPTZ NOT NULL DEFAULT now())');

        $this->addSql("INSERT INTO profiles (name, description, is_default) VALUES
            ('Default', 'Used by every NPC without its own profile.', TRUE)");
        // Test Replies needs no AI service, so a new install answers at once. The others need a choice or a key.
        $this->addSql("INSERT INTO connectors (kind, name, driver, url, model, voice) VALUES
            ('llm', 'Test Replies (No AI)', 'mock', '', '', ''),
            ('llm', 'OpenRouter', 'openai', 'https://openrouter.ai/api/v1/chat/completions', 'google/gemma-4-31b-it', ''),
            ('llm', 'DwemerLLM (Local)', 'openai', 'http://127.0.0.1:1234/v1/chat/completions', 'default', ''),
            ('tts', 'Test Voice (No AI)', 'mock', '', '', ''),
            ('tts', 'PocketTTS (Local)', 'openai', 'http://127.0.0.1:8086/v1/audio/speech', 'pocket-tts', 'alba'),
            ('stt', 'Test Transcript (No AI)', 'mock', '', '', ''),
            ('stt', 'Parakeet (Local)', 'openai', 'http://127.0.0.1:8022/v1/audio/transcriptions', 'parakeet', ''),
            ('stt', 'Faster Whisper (Local)', 'faster_whisper', 'http://127.0.0.1:9876/api/v0/transcribe', '', '')");
        $this->addSql("INSERT INTO settings (scope, name, value)
            SELECT 'global', 'connector.' || kind, to_jsonb(id) FROM connectors WHERE driver = 'mock'");
    }

    /** Refuses to go back: that would delete the player's conversations. */
    public function down(Schema $schema): void {
        $this->throwIrreversibleMigrationException('Restore a database backup instead.');
    }
}
