import { useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import api from '../api';

// Jewellery care, news and events (website plan task 25), published by staff.
const fmt = (d) => (d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' }) : '');

export function JournalPage() {
    const [params, setParams] = useSearchParams();
    const type = params.get('type') ?? '';
    const [data, setData] = useState(null);

    useEffect(() => {
        window.scrollTo(0, 0);
        api.get('/posts', { params: { type: type || undefined } }).then(({ data }) => setData(data)).catch(() => setData({ posts: { data: [] }, types: {} }));
    }, [type]);

    const tabs = [['', 'All'], ...Object.entries(data?.types ?? {})];

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">The Clavira Journal</p>
                <h1 className="font-display text-4xl md:text-5xl">Care, News &amp; Events</h1>
            </section>
            <section className="max-w-6xl mx-auto px-4 py-12">
                <div className="flex flex-wrap justify-center gap-2 mb-10">
                    {tabs.map(([v, l]) => (
                        <button key={v} onClick={() => setParams(v ? { type: v } : {})}
                            className={`text-[11px] uppercase tracking-[0.18em] px-4 py-2 border ${type === v ? 'border-gold bg-gold text-white' : 'border-gold/30 text-charcoal/70'}`}>{l}</button>
                    ))}
                </div>
                {data?.posts?.data?.length === 0 && (
                    <p className="text-center font-display text-xl text-charcoal/60 py-10">Our first stories are being written. Do look again soon.</p>
                )}
                <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
                    {(data?.posts?.data ?? []).map((p) => (
                        <Link key={p.id} to={`/journal/${p.slug}`} className="group block border border-gold/20 bg-white/75 hover:border-gold/50">
                            {p.image && <img src={`/${p.image}`} alt="" loading="lazy" className="w-full aspect-[4/3] object-cover" />}
                            <div className="p-6">
                                <p className="eyebrow text-gold-ink !text-[10px]">{data.types?.[p.type]}{p.type === 'event' && p.event_date ? ` · ${fmt(p.event_date)}` : ''}</p>
                                <h2 className="font-display text-xl mt-2 group-hover:text-gold-ink">{p.title}</h2>
                                {p.excerpt && <p className="text-sm text-charcoal/65 mt-2 leading-relaxed">{p.excerpt}</p>}
                            </div>
                        </Link>
                    ))}
                </div>
            </section>
        </main>
    );
}

export function JournalPost() {
    const { slug } = useParams();
    const [post, setPost] = useState(null);
    const [missing, setMissing] = useState(false);

    useEffect(() => {
        window.scrollTo(0, 0);
        api.get(`/posts/${slug}`).then(({ data }) => setPost(data.post)).catch(() => setMissing(true));
    }, [slug]);

    if (missing) {
        return <main className="py-32 text-center"><h1 className="font-display text-3xl">Story not found</h1><Link to="/journal" className="btn-outline mt-8 inline-block">The Journal</Link></main>;
    }
    if (!post) return <main className="max-w-3xl mx-auto px-4 py-24"><div className="h-60 bg-ivory-dark animate-pulse" /></main>;

    return (
        <main>
            <article className="max-w-3xl mx-auto px-4 py-16">
                <Link to="/journal" className="text-[11px] uppercase tracking-[0.18em] text-gold-ink">← The Journal</Link>
                <h1 className="font-display text-4xl md:text-5xl mt-6">{post.title}</h1>
                <p className="text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mt-4">
                    {post.type === 'event' && post.event_date ? `${fmt(post.event_date)}${post.event_place ? ` · ${post.event_place}` : ''}` : fmt(post.published_at)}
                </p>
                {post.image && <img src={`/${post.image}`} alt="" className="w-full mt-8" />}
                {/* Plain text from staff, kept as paragraphs; never rendered as HTML. */}
                <div className="mt-8 space-y-5 text-charcoal/80 leading-relaxed">
                    {(post.body ?? '').split(/\n{2,}/).map((para, i) => <p key={i} className="whitespace-pre-line">{para}</p>)}
                </div>
            </article>
        </main>
    );
}
