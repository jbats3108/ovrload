import {
    accountNavItems,
    isAccountActive,
    isPathActive,
    isPreferencesActive,
    mobileNavItems,
    preferencesNavItems,
    primaryNavItems,
} from '@/shared/lib/appNav';
import { describe, expect, it } from 'vitest';

describe('isPathActive', () => {
    it('matches exact paths and nested routes', () => {
        expect(isPathActive('/dashboard', '/dashboard')).toBe(true);
        expect(isPathActive('/dashboard/stats', '/dashboard')).toBe(true);
        expect(isPathActive('/history', '/dashboard')).toBe(false);
    });
});

describe('isPreferencesActive', () => {
    it('matches training and appearance preference paths', () => {
        expect(isPreferencesActive('/settings/training')).toBe(true);
        expect(isPreferencesActive('/settings/training/plates')).toBe(true);
        expect(isPreferencesActive('/settings/appearance')).toBe(true);
        expect(isPreferencesActive('/settings/profile')).toBe(false);
    });
});

describe('isAccountActive', () => {
    it('matches account paths without matching preferences', () => {
        expect(isAccountActive('/settings/profile')).toBe(true);
        expect(isAccountActive('/settings/profile/password')).toBe(true);
        expect(isAccountActive('/settings/appearance')).toBe(false);
    });
});

describe('primaryNavItems', () => {
    it('includes admin link when user is admin', () => {
        const links = primaryNavItems({ isAdmin: true });
        expect(links.map((link) => link.label)).toEqual(['Dashboard', 'History', 'Admin']);
        expect(links.map((link) => link.href)).toEqual(['/dashboard', '/history', '/admin']);
    });

    it('omits admin link for non-admin users', () => {
        const links = primaryNavItems({ isAdmin: false });
        expect(links.map((link) => link.label)).toEqual(['Dashboard', 'History']);
    });
});

describe('preferencesNavItems', () => {
    it('returns the preference links', () => {
        const links = preferencesNavItems();
        expect(links.map((link) => link.label)).toEqual(['Training', 'Appearance']);
        expect(links.map((link) => link.href)).toEqual(['/settings/training', '/settings/appearance']);
    });
});

describe('accountNavItems', () => {
    it('returns the account links', () => {
        const links = accountNavItems();
        expect(links.map((link) => link.label)).toEqual(['Profile']);
        expect(links.map((link) => link.href)).toEqual(['/settings/profile']);
    });
});

describe('mobileNavItems', () => {
    it('places admin last for admins', () => {
        const links = mobileNavItems({ isAdmin: true });
        expect(links.map((link) => link.label)).toEqual(['Dashboard', 'History', 'Preferences', 'Account', 'Admin']);
    });

    it('returns four tabs for regular users', () => {
        const links = mobileNavItems({ isAdmin: false });
        expect(links.map((link) => link.label)).toEqual(['Dashboard', 'History', 'Preferences', 'Account']);
    });
});
