/*
  admin-session-tabs.js
  Tracks open admin tabs for UI coordination. Logout must only happen through
  the explicit logout route, not from unload events.
*/
(function () {
    'use strict';

    var userId = window.__ADMIN_USER_ID || null;
    if (!userId) {
        return;
    }

    var key = 'admin_tabs_' + userId;
    var token = Date.now() + '-' + Math.random().toString(36).slice(2);
    var unloadHandled = false;
    try { sessionStorage.setItem('admin_tab_token', token); } catch (e) {}

    window.__adminMarkInternalNavigation = function () {};

    function readMap() {
        try {
            return JSON.parse(localStorage.getItem(key) || '{}');
        } catch (e) {
            return {};
        }
    }

    function writeMap(map) {
        try {
            localStorage.setItem(key, JSON.stringify(map));
        } catch (e) {}
    }

    function addTab() {
        var map = readMap();
        cleanupOld(map);
        map[token] = Date.now();
        writeMap(map);
    }

    function removeTab() {
        var map = readMap();
        cleanupOld(map);
        delete map[token];
        try { writeMap(map); } catch (e) {}
    }

    function cleanupOld(map) {
        var now = Date.now();
        var maxAge = 120000;
        var changed = false;
        for (var k in map) {
            if (Object.prototype.hasOwnProperty.call(map, k) && now - map[k] > maxAge) {
                delete map[k];
                changed = true;
            }
        }
        if (changed) writeMap(map);
    }

    function handleUnload() {
        if (unloadHandled) {
            return;
        }

        unloadHandled = true;
        removeTab();
    }

    addTab();
    setInterval(function () {
        var map = readMap();
        map[token] = Date.now();
        writeMap(map);
        cleanupOld(map);
    }, 30000);

    window.addEventListener('beforeunload', function () {
        try { handleUnload(); } catch (e) {}
    });

    window.addEventListener('pagehide', function (event) {
        if (event.persisted) {
            return;
        }

        try { handleUnload(); } catch (e) {}
    });
})();
