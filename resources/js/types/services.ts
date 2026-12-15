export type ServiceAudienceValue = 'particulier' | 'zakelijk';

export type ServiceAudienceOption = {
    value: ServiceAudienceValue;
    label: string;
};

export type ServiceCard = {
    title: string;
    slug: string;
    image_url: string | null;
    image_srcset: string;
};

export type ServicePackage = {
    audience: ServiceAudienceValue;
    label: string;
    services: ServiceCard[];
};

export type ServiceDetail = {
    title: string;
    slug: string;
    audience: ServiceAudienceOption;
    description: string;
    expectations: string[];
    features: string[];
    image_url: string | null;
    image_srcset: string;
};
