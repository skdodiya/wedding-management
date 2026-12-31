export type SharedProps = {
    appName: string;
    locale: 'en' | 'gu';
    translations: Record<'en' | 'gu', Record<string, string>>;
    auth: {
        user: null | {
            id: number;
            name: string;
            email: string;
            phone?: string | null;
            locale: string;
            role?: string | null;
        };
        family: null | { id: number; name: string };
        wedding: null | { id: number; bride_name: string; groom_name: string; wedding_date?: string | null };
        permissions: { write: boolean; delete: boolean; manage_family: boolean; view: boolean };
    };
    flash: { success?: string | null; error?: string | null };
};
