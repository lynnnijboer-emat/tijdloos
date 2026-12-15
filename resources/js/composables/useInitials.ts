export type UseInitialsReturn = {
    getInitials: (fullName?: string) => string;
};

export function getInitials(fullName?: string): string {
    if (!fullName) {
        return '';
    }

    const names = fullName.trim().split(' ');

    const firstName = names[0];
    const lastName = names[names.length - 1];

    if (firstName === undefined) {
        return '';
    }

    if (names.length === 1 || lastName === undefined) {
        return firstName.charAt(0).toUpperCase();
    }

    return `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase();
}

export function useInitials(): UseInitialsReturn {
    return { getInitials };
}
