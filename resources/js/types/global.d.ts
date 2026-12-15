import type { Auth } from '@/types/auth';

declare global {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            whatsappUrl: string | null;
            googleTagId: string | null;
            [key: string]: unknown;
        };
    }
}
