import { appearance, dashboard } from '@/routes';
import { index as adminIndex } from '@/routes/admin';
import { index as historyIndex } from '@/routes/history';
import { edit as profileEdit } from '@/routes/profile';
import { edit as trainingEdit } from '@/routes/training';

export type AppNavLink = {
    href: string;
    label: string;
    match: string;
};

export function isPathActive(path: string, match: string): boolean {
    return path === match || path.startsWith(`${match}/`);
}

export function isPreferencesActive(path: string): boolean {
    return isPathActive(path, '/settings/training') || isPathActive(path, '/settings/appearance');
}

export function isAccountActive(path: string): boolean {
    return isPathActive(path, '/settings/profile');
}

export function primaryNavItems({ isAdmin }: { isAdmin: boolean }): AppNavLink[] {
    const links: AppNavLink[] = [
        { href: dashboard.url(), label: 'Dashboard', match: '/dashboard' },
        { href: historyIndex.url(), label: 'History', match: '/history' },
    ];

    if (isAdmin) {
        links.push({ href: adminIndex.url(), label: 'Admin', match: '/admin' });
    }

    return links;
}

export function preferencesNavItems(): AppNavLink[] {
    return [
        { href: trainingEdit.url(), label: 'Training', match: '/settings/training' },
        { href: appearance.url(), label: 'Appearance', match: '/settings/appearance' },
    ];
}

export function accountNavItems(): AppNavLink[] {
    return [{ href: profileEdit.url(), label: 'Profile', match: '/settings/profile' }];
}

export function mobileNavItems({ isAdmin }: { isAdmin: boolean }): AppNavLink[] {
    const items: AppNavLink[] = [
        ...primaryNavItems({ isAdmin: false }),
        { href: trainingEdit.url(), label: 'Preferences', match: '/settings/training' },
        { href: profileEdit.url(), label: 'Account', match: '/settings/profile' },
    ];

    if (isAdmin) {
        items.push({ href: adminIndex.url(), label: 'Admin', match: '/admin' });
    }

    return items;
}
