# Melaku Digital Inc. — Company Website

The website of Melaku Digital Inc., a Canadian software company based in Toronto that builds websites, apps and AI systems for clients and runs products of its own.

**Live site:** [melakudigitalinc.com](https://melakudigitalinc.com/)

Built and maintained by Etefworkie Melaku · [Portfolio](https://etef738.github.io/portfolio/) · [GitHub](https://github.com/melakunet)

## Highlights

### AI chat assistant

The website chat sends each conversation to `api/chat.php`, which calls the Google Gemini API from the server. The browser never sees the API key.

- **Key stays on the server.** The key is read from a PHP file outside `public_html` (`private/gemini-key.php`). If that file has no key, it falls back to the `GEMINI_API_KEY` environment variable. The key is never in this repository and is sent to the API in a request header, not in the URL.
- **Origin check.** Only `POST` requests whose origin is `melakudigitalinc.com`, `www.melakudigitalinc.com`, `localhost` or `127.0.0.1` are accepted.
- **Rate limit.** Each visitor can send up to 20 messages per 10 minutes.
- **Input limits.** The request body is capped, only the latest 20 turns are kept, and each message is cut to 1,000 characters.
- **Private error logging.** Visitors see a short, friendly error. Full error details go to a log file outside `public_html`.
- **Answer rules.** Company facts live in the server-side prompt. The assistant only discusses Melaku Digital Inc., its services, products and client work. It never invents prices, features, clients or numbers, says when it does not have a detail, and politely redirects off-topic questions.

### Built for AI agents

The site publishes the same facts in forms that AI agents and tools can read.

- **MCP server at `/mcp`.** `api/mcp.php` is a read-only [Model Context Protocol](https://modelcontextprotocol.io/) server (Streamable HTTP, JSON-RPC). Its tools, defined in `api/mcp-tools.json`, are: `get_company_info`, `list_products`, `get_product`, `list_services`, `get_contact_info` and `get_faq`.
- **Server card.** `.well-known/mcp/server-card.json` describes the MCP server and its tools.
- **WebMCP.** `js/webmcp.js` registers read-only tools in the browser (`get_company_info`, `list_products`, `get_product`, `get_contact_info`). The contact forms are also marked up as WebMCP tools (`send_inquiry`, `request_call_flow_review`).
- **One source of truth.** `api/site-data.json` holds the company, services, products, FAQ, pages and blog list. The MCP server and WebMCP tools both read from it.
- **Machine-readable pages.** `llms.txt` summarises the site for language models. `index.md` is a Markdown version of the home page, served to clients that ask for `text/markdown`.
- **Discovery.** `sitemap.xml`, `robots.txt` (with content signals) and `Link` headers set in `.htaccess` point agents to `llms.txt`, the sitemap and the server card.

### Website

- **Pages:** home, About, Contact, Privacy Policy and Terms of Use.
- **Landing page** for an AI receptionist for auto repair and collision shops (`ai-receptionist-auto-repair.html`), with a request form for a free call-flow review.
- **Blog** (`blog/`) with four articles, animated graphics and cards linking to the company's product blogs.
- **Contact form** powered by Web3Forms, plus phone and email.
- **Products and client work** shown with live links, structured data (Schema.org JSON-LD) and Open Graph tags.

## Products shown on the site

| Product | What it is | Link |
| --- | --- | --- |
| Hyremot | AI job platform | [hyremot.app](https://hyremot.app/) |
| Hyremot Interview | AI interview practice app for iPhone, iPad and Android | [App Store](https://apps.apple.com/app/id6836757053) · [Google Play](https://play.google.com/store/apps/details?id=com.melakudigital.interviewpractice) |
| Hyremo AI | AI receptionist | [hyremo.ai](https://hyremo.ai/) |
| Hyremo Studio | AI content and marketing studio | [hyremo.pro](https://www.hyremo.pro/) |
| HeartScene | AI companion platform (closed beta, adults 18+) | [heartscene.netlify.app](https://heartscene.netlify.app/) |
| Rhythm Journal | Private iOS journal | [rhythmjournal.app](https://rhythmjournal.app/) |
| Hyremo Bill | Invoicing and billing app | [hyremo.app](https://hyremo.app/) |
| Hyremo Local | Local business directory for Ontario and Alberta (preview) | [hyremo.online](https://hyremo.online/) |
| CinMovie | Movie and cinema guide (not released yet) | — |

Client work: [Damot Auto](https://damotauto.ca/) and [BARKAN B LTD](https://barkanbltd.ca/) (client websites). This website, [melakudigitalinc.com](https://melakudigitalinc.com/), is also built and run by the company.

## Tech stack

- HTML5, CSS3 and vanilla JavaScript (no framework, no build step)
- PHP for the chat assistant and the MCP server
- Google Gemini API for the chat assistant
- Web3Forms for contact forms
- Apache `.htaccess` (rewrites, MIME types and headers)
- Google Fonts

## Project structure

```
.
├── index.html                  Home page
├── about.html                  About page
├── contact.html                Contact page and form
├── ai-receptionist-auto-repair.html  AI receptionist landing page for auto shops
├── privacy.html, terms.html    Legal pages
├── blog/                       Blog index and articles
├── css/
│   ├── style.css               Main site styles
│   └── blog.css                Blog and landing page styles
├── js/
│   ├── script.js               Site scripts, including the chat widget
│   ├── blog.js                 Blog animations and reveal effects
│   └── webmcp.js               WebMCP tool registration
├── api/
│   ├── chat.php                Server side of the AI chat assistant
│   ├── mcp.php                 Read-only MCP server (served at /mcp)
│   ├── mcp-tools.json          MCP tool definitions
│   └── site-data.json          Company, product and page data
├── .well-known/mcp/server-card.json  MCP server card
├── assets/                     Images, icons and logos
├── llms.txt, index.md          Machine-readable site summaries
├── sitemap.xml, robots.txt     Search and crawler files
└── .htaccess                   Rewrites, MIME types and Link headers
```

## Run locally

Static pages can be opened directly in a browser.

To test the PHP endpoints (chat and MCP), start PHP's built-in server from the repository folder. PHP 7.4 or later with the cURL and mbstring extensions is required.

```bash
php -S localhost:8000
```

Then open <http://localhost:8000>. The `.htaccess` rules do not run on PHP's built-in server, so call the MCP server at `/api/mcp.php` instead of `/mcp`.

To use the chat locally, provide your own Gemini API key in one of two ways. Never commit a key.

- Set an environment variable before starting the server:

  ```bash
  GEMINI_API_KEY=your-key php -S localhost:8000
  ```

- Or create `private/gemini-key.php` in the folder that contains the site folder (outside the web root):

  ```php
  <?php return ['key' => 'your-key'];
  ```

## Deployment

The site is hosted on Hostinger and deployed from this repository's `master` branch through Hostinger's Git integration. The chat key file (`private/gemini-key.php`) is created once on the server, outside `public_html`, and is never part of a deployment.

---

© 2026 Melaku Digital Inc. · [info@melakudigitalinc.com](mailto:info@melakudigitalinc.com)
