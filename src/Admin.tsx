import { Button, Card, http, httpErrorToHuman, Input, PageContentBlock, PageHeading, Spinner, toast } from '@pterodactyl/sdk';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { ADMIN, get, type Overview, type Row } from './api';
import { useWords } from './words';

const TONE = { ready: 'good', paused: 'bad', gone: 'quiet', moved: 'wait' } as const;

export default function Admin() {
    const { t, dir, silent, locale } = useWords();
    const queries = useQueryClient();
    const [code, setCode] = useState('');
    const [ask, setAsk] = useState<'new' | 'end' | null>(null);
    const wrong = (trouble: unknown) => toast.error(httpErrorToHuman(trouble));
    const { data, error, refetch } = useQuery({ queryKey: ['bridge', 'admin'], queryFn: () => get<Overview>(ADMIN), refetchInterval: code ? 5000 : 30_000 });
    const again = () => queries.invalidateQueries({ queryKey: ['bridge', 'admin'] });
    const show = useMutation({ mutationFn: () => get<{ code: string }>(`${ADMIN}/code`), onSuccess: (got) => setCode(got.code), onError: wrong });
    const make = useMutation({
        mutationFn: async () => (await http.post<{ code: string }>(`${ADMIN}/code`)).data,
        onSuccess: (got) => {
            setCode(got.code);
            setAsk(null);
            void again();
        },
        onError: wrong,
    });
    const end = useMutation({
        mutationFn: () => http.delete(`${ADMIN}/code`),
        onSuccess: () => {
            setCode('');
            setAsk(null);
            void again();
        },
        onError: wrong,
    });
    const test = useMutation({ mutationFn: async () => (await http.post<{ good: boolean }>(`${ADMIN}/test`)).data, onSuccess: ({ good }) => (good ? toast.success(t('admin.good')) : toast.error(t('admin.silent'))), onError: wrong });
    const copy = () =>
        navigator.clipboard?.writeText(code).then(
            () => toast.success(t('admin.copied')),
            () => toast.error(t('admin.copy_self')),
        ) ?? toast.error(t('admin.copy_self'));
    const at = (time: number, style: 'date' | 'both' = 'date') => new Intl.DateTimeFormat(locale, style === 'date' ? { dateStyle: 'medium' } : { dateStyle: 'medium', timeStyle: 'short' }).format(time * 1000);
    const says = (row: Row) => (row.ends !== null && row.state !== 'gone' ? t('admin.ends', { date: at(row.ends) }) : t(`admin.is_${row.state}`));

    return (
        <PageContentBlock title={t('title')}>
            <div dir={dir} className='bridgex-page'>
                <PageHeading title={t('title')} description={t('description')} />
                {!data || silent ? (
                    error ? (
                        <div role='alert' className='bridgex-box bridgex-line'>
                            <p>{httpErrorToHuman(error)}</p>
                            <Button onClick={() => void refetch()}>{t('again')}</Button>
                        </div>
                    ) : (
                        <Spinner centered />
                    )
                ) : (
                    <>
                        <Card title={t('admin.shop')}>
                            <div className='bridgex-stack'>
                                {data.shop ? (
                                    <div>
                                        <p className='bridgex-state'>
                                            <span aria-hidden className='bridgex-dot' data-tone='good' />
                                            <span className='bridgex-strong'>
                                                <bdi>{data.name || data.shop}</bdi>
                                            </span>
                                        </p>
                                        <p className='bridgex-quiet'>
                                            <bdi dir='ltr'>{data.shop}</bdi>
                                        </p>
                                        <p className='bridgex-quiet'>
                                            {t('admin.seen', { date: at(data.seen ?? 0, 'both') })} {t('admin.people', { count: data.people })}
                                        </p>
                                    </div>
                                ) : (
                                    <p>{t(data.made ? 'admin.waits' : 'admin.none')}</p>
                                )}
                                {code && (
                                    <div className='bridgex-stack'>
                                        <label className='bridgex-field'>
                                            <span>{t('admin.code')}</span>
                                            <Input readOnly dir='ltr' value={code} onFocus={(event) => event.currentTarget.select()} />
                                        </label>
                                        <p className='bridgex-quiet'>{t('admin.code_help')}</p>
                                    </div>
                                )}
                                {ask ? (
                                    <div className='bridgex-stack' role='alert'>
                                        <p>{t(ask === 'new' ? 'admin.ask_new' : 'admin.ask_end')}</p>
                                        <div className='bridgex-buttons'>
                                            <Button isLoading={make.isPending || end.isPending} onClick={() => (ask === 'new' ? make : end).mutate()}>
                                                {t(ask === 'new' ? 'admin.new' : 'admin.end')}
                                            </Button>
                                            <Button isSecondary onClick={() => setAsk(null)}>
                                                {t('cancel')}
                                            </Button>
                                        </div>
                                    </div>
                                ) : (
                                    <div className='bridgex-buttons'>
                                        {code ? (
                                            <Button onClick={() => void copy()}>{t('admin.copy')}</Button>
                                        ) : data.made ? (
                                            <Button isSecondary={!!data.shop} isLoading={show.isPending} onClick={() => show.mutate()}>
                                                {t('admin.show')}
                                            </Button>
                                        ) : (
                                            <Button isLoading={make.isPending} onClick={() => make.mutate()}>
                                                {t('admin.start')}
                                            </Button>
                                        )}
                                        {data.shop && (
                                            <Button isSecondary isLoading={test.isPending} onClick={() => test.mutate()}>
                                                {t('admin.test')}
                                            </Button>
                                        )}
                                        {data.made && (
                                            <>
                                                <Button isSecondary onClick={() => setAsk('new')}>
                                                    {t('admin.new')}
                                                </Button>
                                                <Button isSecondary onClick={() => setAsk('end')}>
                                                    {t('admin.end')}
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                )}
                            </div>
                        </Card>
                        {data.services.length > 0 && (
                            <Card title={t('admin.servers')}>
                                <ul className='bridgex-list'>
                                    {data.services.map((row) => (
                                        <li key={row.service} className='bridgex-line'>
                                            <div>
                                                <p className='bridgex-strong'>
                                                    <bdi>{row.name ?? t('admin.is_gone')}</bdi>
                                                </p>
                                                <p className='bridgex-quiet'>
                                                    {t('admin.service', { number: row.service })} {row.owner && <bdi>{row.owner}</bdi>}
                                                </p>
                                            </div>
                                            <div className='bridgex-end'>
                                                <p className='bridgex-state'>
                                                    <span aria-hidden className='bridgex-dot' data-tone={row.ends !== null ? 'bad' : TONE[row.state]} />
                                                    <span>{says(row)}</span>
                                                </p>
                                                {row.until !== null && row.state === 'ready' && <p className='bridgex-quiet'>{t('near.until', { date: at(row.until) })}</p>}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        )}
                    </>
                )}
            </div>
        </PageContentBlock>
    );
}
