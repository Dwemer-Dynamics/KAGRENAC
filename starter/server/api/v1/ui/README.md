# Dashboard API

The dashboard pages use these addresses. The game never does.

Every request that changes something is a `POST` with the header `X-Mod-Request: dashboard` and must come from a page
of this server (`Mod\Lib\SameOriginRequest`). That works from any computer. It stops other web sites, not other people:
whoever can open the dashboard can use it. To keep a server private, limit its address, firewall or login in the web
server.

Replies are `{"protocol":2,"ok":true,…}` or `{"protocol":2,"ok":false,"error":{"code","message"}}`. The message is
shown to the player as it is.

An API key is never sent back. Pages only learn whether one is saved.
