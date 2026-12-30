import type { MovementType, Role } from '@/types';

const money = new Intl.NumberFormat('en', { style: 'currency', currency: 'BRL' });
const dateTime = new Intl.DateTimeFormat('en', { dateStyle: 'medium', timeStyle: 'short' });
const number = new Intl.NumberFormat('en');

export const formatMoney = (cents: number) => money.format(cents / 100);
export const formatDateTime = (iso: string) => dateTime.format(new Date(iso));
export const formatNumber = (value: number) => number.format(value);
export const formatSigned = (value: number) => (value > 0 ? `+${number.format(value)}` : number.format(value));

export const MOVEMENT_LABELS: Record<MovementType, string> = { receipt: 'Receipt', issue: 'Issue', count: 'Count' };
export const ROLE_LABELS: Record<Role, string> = { admin: 'Administrator', manager: 'Manager', operator: 'Operator' };
