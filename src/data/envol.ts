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
