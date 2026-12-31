import { Button, http, httpErrorToHuman, toast, useCurrentServerUuid } from '@pterodactyl/sdk';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { DOOR, get, over, type Line, type Near as All } from './api';
import { useWords } from './words';

function Row({ one, named }: { one: Line; named?: boolean }) {
    const { t, locale } = useWords();
    const go = useMutation({ mutationFn: () => over(one.bill === null ? { service: one.service } : { bill: one.bill }), onError: (trouble) => toast.error(httpErrorToHuman(trouble)) });
    const day = (at: number) => new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(at * 1000);
    const says = one.ends !== null ? t('near.ends', { date: day(one.ends) }) : one.paused ? t('near.paused') : one.bill !== null ? t('near.bill') : one.until !== null ? t('near.until', { date: day(one.until) }) : t('near.runs');
    const urgent = one.ends !== null || one.paused || one.bill !== null;
    return (
        <div className='bridgex-box bridgex-line'>
            <span className='bridgex-state'>
                <span aria-hidden className='bridgex-dot' data-tone={one.ends !== null || one.paused ? 'bad' : one.bill !== null ? 'wait' : 'good'} />
                <span>
                    {named && (
                        <>
                            <bdi className='bridgex-strong'>{one.name}</bdi>
                            {': '}
                        </>
                    )}
                    {says}
                    {one.price && !urgent && (
                        <span className='bridgex-quiet bridgex-price'>
                            {' '}
                            <bdi>{one.price}</bdi>
                        </span>
                    )}
                </span>
            </span>
            <Button isSecondary={!urgent} isLoading={go.isPending || go.isSuccess} onClick={() => go.mutate()}>
                {t(one.bill !== null ? 'near.pay' : 'near.shop')}
            </Button>
        </div>
    );
}

/** Somebody came from the shop to connect both accounts. Nothing happens before they say so here. */
function Connect({ shop, waits }: { shop: string; waits: NonNullable<All['waits']> }) {
    const { t } = useWords();
    const queries = useQueryClient();
    const wrong = (trouble: unknown) => toast.error(httpErrorToHuman(trouble));
    const yes = useMutation({ mutationFn: async () => window.location.assign((await http.post<{ url: string }>(`${DOOR}/join`)).data.url), onError: wrong });
    const no = useMutation({ mutationFn: () => http.delete(`${DOOR}/join`), onSuccess: () => queries.invalidateQueries({ queryKey: ['bridge', 'near'] }), onError: wrong });
    return (
        <div className='bridgex-box bridgex-stack'>
            <p className='bridgex-strong'>{t('join.title', { shop: shop || t('join.the_shop') })}</p>
            <p>{t('join.who', { called: waits.called, me: waits.me })}</p>
            <p className='bridgex-quiet'>{t('join.only')}</p>
            <div className='bridgex-buttons'>
                <Button isLoading={yes.isPending || yes.isSuccess} onClick={() => yes.mutate()}>
                    {t('join.yes')}
                </Button>
                <Button isSecondary disabled={yes.isPending || yes.isSuccess} isLoading={no.isPending} onClick={() => no.mutate()}>
                    {t('join.no')}
                </Button>
            </div>
        </div>
    );
}

/** Above the servers. A paused server cannot be opened, so this is the way to bring it back. */
export function Near() {
    const { t, dir, silent } = useWords();
    const { data } = useQuery({ queryKey: ['bridge', 'near'], queryFn: () => get<All>(`${DOOR}/near`), staleTime: 60_000 });
    if (silent || !data || (!data.waits && !data.other && !data.services.length)) return null;
    return (
        <div dir={dir} className='bridgex-near'>
            {data.other && <p className='bridgex-box'>{t('near.other', { email: data.other })}</p>}
            {data.waits && <Connect shop={data.shop} waits={data.waits} />}
            {data.services.map((one) => (
                <Row key={one.service} named one={one} />
            ))}
        </div>
    );
}

/** On the page of a server: until when it is paid. Only for its owner. */
export function Here() {
    const { dir, silent } = useWords();
    const uuid = useCurrentServerUuid();
    const { data } = useQuery({ queryKey: ['bridge', 'here', uuid], enabled: !!uuid, queryFn: () => get<{ service: Line | null }>(`${DOOR}/here/${uuid}`), staleTime: 60_000 });
    if (silent || !data?.service) return null;
    return (
        <div dir={dir} className='bridgex-near'>
            <Row one={data.service} />
        </div>
    );
}
