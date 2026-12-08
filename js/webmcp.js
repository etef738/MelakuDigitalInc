/*
 * WebMCP tools for in-browser AI agents (Chrome's navigator.modelContext).
 * Read-only: they return public facts from /api/site-data.json.
 * The contact form is also exposed as a declarative tool (see the form's
 * toolname / tooldescription attributes); the visitor still presses Send.
 */
(function () {
    'use strict';

    var mc = (typeof navigator !== 'undefined' && navigator.modelContext) ||
             (typeof document !== 'undefined' && document.modelContext);
    if (!mc || typeof mc.registerTool !== 'function') {
        return; // Browser has no WebMCP support: nothing to do.
    }

    var dataPromise = null;
    function siteData() {
        if (!dataPromise) {
            dataPromise = fetch('/api/site-data.json', { credentials: 'omit' }).then(function (r) {
                if (!r.ok) { throw new Error('Could not load site data (' + r.status + ')'); }
                return r.json();
            });
        }
        return dataPromise;
    }

    function asText(obj) {
        return { content: [{ type: 'text', text: JSON.stringify(obj, null, 2) }] };
    }

    function norm(s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); }

    function group(p) {
        if (p.type === 'client-work') { return 'client'; }
        var s = String(p.status || '').toLowerCase();
        return (s.indexOf('preview') === 0 || s.indexOf('developed') === 0) ? 'soon' : 'live';
    }

    function find(products, name) {
        var want = norm(name);
        if (!want) { return null; }
        for (var i = 0; i < products.length; i++) { if (norm(products[i].name) === want) { return products[i]; } }
        for (var j = 0; j < products.length; j++) { if (norm(products[j].name).indexOf(want) !== -1) { return products[j]; } }
        return null;
    }

    var readOnly = { readOnlyHint: true };

    var tools = [
        {
            name: 'get_company_info',
            description: 'Who Melaku Digital Inc. is: a summary of the Canadian software company, its location, email, phone, business hours and social links.',
            inputSchema: { type: 'object', properties: {} },
            annotations: readOnly,
            execute: function () {
                return siteData().then(function (d) { return asText({ company: d.company, pages: d.pages }); });
            }
        },
        {
            name: 'list_products',
            description: 'List Melaku Digital Inc. products and client work with their status, links and support emails. Optional status filter: live, soon or client.',
            inputSchema: {
                type: 'object',
                properties: { status: { type: 'string', enum: ['all', 'live', 'soon', 'client'], description: 'Filter by status. Default: all.' } }
            },
            annotations: readOnly,
            execute: function (args) {
                var want = (args && args.status) || 'all';
                return siteData().then(function (d) {
                    return asText(d.products.filter(function (p) { return want === 'all' || group(p) === want; })
                        .map(function (p) { return { name: p.name, status: p.status, summary: p.summary, links: p.links, support: p.support }; }));
                });
            }
        },
        {
            name: 'get_product',
            description: 'Full details of one Melaku Digital Inc. product or client project by name, for example "Hyremo AI" or "Rhythm Journal".',
            inputSchema: {
                type: 'object',
                properties: { name: { type: 'string', description: 'Product or project name.' } },
                required: ['name']
            },
            annotations: readOnly,
            execute: function (args) {
                return siteData().then(function (d) {
                    var p = find(d.products, args && args.name);
                    if (!p) {
                        return asText({ error: 'No product with that name.', known: d.products.map(function (x) { return x.name; }) });
                    }
                    return asText(p);
                });
            }
        },
        {
            name: 'get_contact_info',
            description: 'How to reach Melaku Digital Inc. (email, phone, hours, contact page), or the support email for one of its products.',
            inputSchema: {
                type: 'object',
                properties: { product: { type: 'string', description: 'Optional product name, to get that product\'s support contact.' } }
            },
            annotations: readOnly,
            execute: function (args) {
                return siteData().then(function (d) {
                    var c = d.company;
                    var out = { email: c.email, phone: c.phone, hours: c.hours, contactPage: d.pages.contact };
                    var p = args && args.product ? find(d.products, args.product) : null;
                    if (p) { out.product = { name: p.name, support: p.support, links: p.links }; }
                    return asText(out);
                });
            }
        }
    ];

    tools.forEach(function (tool) {
        try {
            mc.registerTool(tool);
        } catch (e) {
            if (window.console) { console.warn('WebMCP: could not register ' + tool.name, e); }
        }
    });
})();
