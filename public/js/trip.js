// Driving time from the visitor to the nurseries, for the map on the nurseries page
(function () {
    // about 100 metres: close enough for a driving time, without handing out the exact spot
    function roundPoint(lat, lng) {
        return [Number(lat.toFixed(3)), Number(lng.toFixed(3))];
    }

    // when the routing service does not answer: the straight distance, a bit longer for the streets, at city speed
    function estimateMinutes(from, to) {
        const rad = (deg) => deg * Math.PI / 180;
        const h = Math.sin(rad(to[0] - from[0]) / 2) ** 2
            + Math.cos(rad(from[0])) * Math.cos(rad(to[0])) * Math.sin(rad(to[1] - from[1]) / 2) ** 2;
        const km = 2 * 6371 * Math.asin(Math.sqrt(h));

        return Math.max(1, Math.round(km * 1.3 / 25 * 60));
    }

    // the same trip is asked for only once, and kept while the tab is open
    const known = new Map();

    async function ask(from, to) {
        try {
            const points = from[1] + ',' + from[0] + ';' + to[1] + ',' + to[0];
            const res = await fetch('https://router.project-osrm.org/route/v1/driving/' + points + '?overview=full&geometries=geojson', {
                signal: AbortSignal.timeout(6000),
            });
            const data = await res.json();
            if (data.code !== 'Ok') throw new Error(data.code);

            return {
                minutes: Math.max(1, Math.round(data.routes[0].duration / 60)),
                // the service answers longitude first, the map wants latitude first
                path: data.routes[0].geometry.coordinates.map(([lng, lat]) => [lat, lng]),
                onRoads: true,
            };
        } catch {
            return { minutes: estimateMinutes(from, to), path: [from, to], onRoads: false };
        }
    }

    function saved(key) {
        try { return JSON.parse(sessionStorage.getItem(key)); } catch { return null; }
    }

    // the road from one point to another
    function route(from, to) {
        const key = 'road:' + from.join() + ';' + to.join();

        if (!known.has(key)) {
            const kept = saved(key);
            const answer = kept ? Promise.resolve(kept) : ask(from, to);
            known.set(key, answer);
            answer.then((result) => {
                // a failed one is tried again next time
                if (!result.onRoads) return known.delete(key);
                // a full or blocked storage only means asking again later
                try { sessionStorage.setItem(key, JSON.stringify(result)); } catch {}
            });
        }

        return known.get(key);
    }

    window.trip = { roundPoint, estimateMinutes, route };
})();
