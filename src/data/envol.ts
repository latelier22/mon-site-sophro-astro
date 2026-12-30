export const envol = {
  sessions: 6,
  weeks: 8,
  individualPrice: 360,
  discoveryPrice: 300,
  duoPrice: 420,
  offerEndDate: "2027-01-31",
} as const;

export const envolOfferEndLabel = new Intl.DateTimeFormat("fr-FR", {
  dateStyle: "long",
  timeZone: "Europe/Paris",
}).format(new Date(envol.offerEndDate));

// Site statique : l’expiration reste inactive sans accord et nouvelle compilation.
const parisDate = new Intl.DateTimeFormat("sv-SE", {
  timeZone: "Europe/Paris",
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
}).format(new Date());

export const showDiscoveryOffer =
  import.meta.env.PUBLIC_ENVOL_AUTO_EXPIRY !== "true" || parisDate <= envol.offerEndDate;
