import { http } from '@pterodactyl/sdk';

export interface Line {
    service: number;
    name: string | null;
    /** by the shop */
    paused: boolean;
    until: number | null;
    state: string | null;
    /** when the server will be deleted */
    ends: number | null;
    price: string | null;
    /** a bill that waits */
    bill: number | null;
}
export interface Near {
    shop: string;
    /** the address of the account a link of the shop was for, when somebody else is signed in */
    other: string | null;
    waits: { called: string; me: string } | null;
    services: Line[];
}
export interface Row {
    service: number;
    state: 'ready' | 'paused' | 'gone' | 'moved';
    name: string | null;
    short: string | null;
    owner: string | null;
    until: number | null;
    ends: number | null;
}
export interface Overview {
    made: number | null;
    shop: string | null;
    name: string | null;
    seen: number | null;
    people: number;
    services: Row[];
}
export const DOOR = '/extensions/bridge';
export const ADMIN = '/api/admin/extensions/bridge';
export const get = async <T,>(path: string) => (await http.get<T>(path)).data;

export async function over(body: { service?: number; bill?: number }) {
    const { data } = await http.post<{ url: string }>(`${DOOR}/over`, body);
    window.location.assign(data.url);
}
