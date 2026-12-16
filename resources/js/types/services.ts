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
    /** Document title: the SEO title from the admin, or the title. */
    seo_title: string;
    audience: ServiceAudienceOption;
    description: string;
    details_heading: string | null;
    details: string;
    expectations: string[];
    features: string[];
    price_card: ServicePriceCard | null;
    faqs: ServiceFaq[];
    image_url: string | null;
    image_srcset: string;
};

export type ServicePriceCard = {
    title: string | null;
    subtitle: string | null;
    price: string | null;
    features: string[];
};

export type ServiceFaq = {
    question: string;
    answer: string;
};
