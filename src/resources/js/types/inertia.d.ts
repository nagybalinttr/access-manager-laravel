import '@inertiajs/core';

export type AuthUser = {
    id: number;
    name: string;
    email: string;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            appName: string;
            auth: {
                user: AuthUser | null;
            };
            status: string | null;
            sessionLifetime: number | null;
        };
    }
}
