// La branche stats inclut la mesure d’audience dans les compilations de production.
export const statsEnabled = import.meta.env.PROD && (import.meta.env.PUBLIC_SITE_STATS ?? "true") === "true";
