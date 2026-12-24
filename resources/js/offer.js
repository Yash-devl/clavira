import { useEffect, useState } from 'react';
import api from './api';

// The live offer, fetched once per visit and shared by every product card
// (the "Flat 100% off on making charges" line in the reference cards).
let request = null;

export function useCurrentOffer() {
    const [offer, setOffer] = useState(null);
    useEffect(() => {
        request ??= api.get('/offers').then(({ data }) => data.offers?.[0] ?? null).catch(() => null);
        let live = true;
        request.then((o) => live && setOffer(o));
        return () => { live = false; };
    }, []);
    return offer;
}
