/**
 * Password generator (D8). Runs only in the browser and uses the
 * cryptographically secure crypto.getRandomValues(), unlike the legacy
 * generator, which used Math.random().
 */

export const PASSWORD_CHARACTERS =
    'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+[]{};:,.?';

export const GENERATED_PASSWORD_LENGTH = 18;

export function generatePassword(length: number = GENERATED_PASSWORD_LENGTH): string {
    const characters = PASSWORD_CHARACTERS;
    // Random bytes at or above this limit are skipped. Otherwise `byte % characters.length`
    // would pick the first characters more often than the others (modulo bias).
    const limit = 256 - (256 % characters.length);
    let password = '';

    while (password.length < length) {
        for (const byte of crypto.getRandomValues(new Uint8Array(length))) {
            if (byte < limit && password.length < length) {
                password += characters[byte % characters.length];
            }
        }
    }

    return password;
}
