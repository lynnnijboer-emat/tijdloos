export type ProjectCategory = {
    name: string;
    slug: string;
};

export type ProjectCard = {
    title: string;
    slug: string;
    location: string | null;
    cover_image_url: string | null;
    cover_image_srcset: string;
    categories: ProjectCategory[];
};
