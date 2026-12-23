"use strict";

const $ = id => document.getElementById(id);
const labels = {visitors:"Visiteurs", visits:"Visites", views:"Pages vues", clicks:"Clics"};
const number = n => n.toLocaleString("fr-FR");
const percent = (part, total) => total ? number(Math.round(100 * part / total)) + " %" : "—";
const pad = n => String(n).padStart(2, "0");
const monthOf = date => date.slice(0,7);
const dateLabel = (date, options) => new Date(date + "T12:00Z").toLocaleDateString("fr-FR", {timeZone:"UTC", ...options});
const dayLabel = date => dateLabel(date, {day:"numeric",month:"long"});
const monthLabel = month => dateLabel(month + "-01", {month:"long",year:"numeric"});
function shift(month, offset, day = 1) {
  const [y,m] = month.split("-").map(Number);
  return new Date(Date.UTC(y,m-1+offset,day)).toISOString().slice(0,10);
}
const adjacent = (month, offset) => monthOf(shift(month, offset));
const endOf = month => shift(month,1,0);

let data, day, summary, period, loading = false;
let metric = "visitors";

function element(tag, text, className) {
  const node = document.createElement(tag);
  if (text !== undefined) node.textContent = text;
  if (className) node.className = className;
  return node;
}

function counters() {
  return {visitors:0, visits:0, views:0, clicks:0, actions:{}};
}

// Les premières vues du mois et celles du jour sont deux compteurs distincts.
function aggregate(start, end, singleDay) {
  const site = counters();
  const pages = Object.fromEntries(Object.keys(data.pages).map(id => [id, counters()]));
  const sources = {}, screens = {};
  const add = (group, key, n) => group[key] = (group[key] || 0) + n;
  for (const [date, id, key, n] of data.rows) {
    if (date < start || date > end) continue;
    const target = id === "*" ? site : pages[id];
    if (!target) continue;
    if (key === (singleDay ? "daily" : "monthly")) target.visitors += n;
    else if (key === "visits" || key === "views") target[key] += n;
    else if (key.startsWith("source:")) add(sources,key.slice(7),n);
    else if (key.startsWith("screen:")) add(screens,key.slice(7),n);
    else if (key.startsWith("click:")) {
      for (const scope of [site,target]) {
        scope.clicks += n;
        add(scope.actions,key.slice(6),n);
      }
    }
  }
  return {site,pages,sources,screens};
}

function dailySeries(month) {
  const days = {};
  for (const [date,id,key,n] of data.rows) {
    if (monthOf(date) !== month) continue;
    const point = days[date.slice(-2)] ??= counters();
    if (key.startsWith("click:")) point.clicks += n;
    else if (id === "*") {
      if (key === "daily") point.visitors += n;
      if (key === "visits" || key === "views") point[key] += n;
    }
  }
  return Array.from({length:Number(endOf(month).slice(-2))}, (_,i) =>
    month + "-" + pad(i+1) <= data.today ? days[pad(i+1)] || counters() : null);
}

function sparkline(values) {
  const svg = document.createElementNS("http://www.w3.org/2000/svg","svg");
  const line = document.createElementNS(svg.namespaceURI,"polyline");
  svg.setAttribute("viewBox","0 0 100 40");
  svg.setAttribute("aria-hidden","true");
  const max = Math.max(...values,1);
  line.setAttribute("points",values.map((n,i) => (100*i/(values.length-1)) + "," + (38-36*n/max)).join(" "));
  line.setAttribute("stroke","currentColor");
  line.setAttribute("stroke-width","2");
  line.setAttribute("fill","none");
  svg.append(line);
  return svg;
}

function renderCards(previous, series) {
  $("cards").replaceChildren();
  for (const [key,label] of Object.entries(labels)) {
    const current = summary.site[key], before = previous.site[key];
    const card = element("button",undefined,"card");
    card.setAttribute("aria-pressed",key === metric);
    let delta = "Sans comparaison";
    if (before) delta = (current > before ? "+" : "") + percent(current-before,before) + " · " + number(before) + " avant";
    else if (previous.site.views) delta = "0 avant";
    card.append(element("span",label),element("strong",number(current)),
      element("span",delta,"delta" + (current < before ? " negative" : "")));
    const values = series.filter(Boolean).map(d => d[key]);
    if (!day && values.length > 1 && current < 10000) card.append(sparkline(values));
    card.onclick = () => {
      metric = key;
      render();
      $("cards").querySelector('[aria-pressed=true]').focus({preventScroll:true});
    };
    $("cards").append(card);
  }
}

function renderChart(series, previous) {
  $("chart-title").textContent = labels[metric] + " par jour";
  $("reset-day").hidden = !day;
  const peak = Math.max(1,...series.concat(previous).map(d => d?.[metric] || 0));
  const max = 4 * Math.ceil(peak / 4);
  const chart = $("chart");
  chart.replaceChildren();
  const axis = $("axis");
  axis.replaceChildren();
  for (let i=4; i>=0; i--) axis.append(element("span",number(max*i/4)));
  const instruction = day ? dayLabel(day) + " · " + number(summary.site[metric]) + " — Cliquez de nouveau pour revenir au mois."
    : "Sélectionnez une barre pour consulter les chiffres de cette journée.";
  $("reading").textContent = instruction;
  series.forEach((point,i) => {
    const date = data.month + "-" + pad(i+1);
    const button = element("button",undefined,"day");
    const value = point?.[metric], before = previous[i]?.[metric];
    const text = dayLabel(date) + " · " + number(value ?? 0) +
      (before == null ? "" : " contre " + number(before) + " le " + dayLabel(adjacent(data.month,-1) + "-" + pad(i+1)));
    button.setAttribute("aria-label",text);
    button.setAttribute("aria-pressed",day === date);
    button.disabled = !point;
    for (const n of [value,before]) {
      const bar = element("i");
      bar.style.height = ((n || 0)*100/max) + "%";
      button.append(bar);
    }
    if (!i || (i+1)%5 === 0 || (i === series.length-1 && i === 27)) button.append(element("span",i+1));
    button.onmouseenter = button.onfocus = () => $("reading").textContent = text;
    button.onmouseleave = button.onblur = () => $("reading").textContent = instruction;
    button.onclick = () => {
      day = day === date ? null : date;
      render();
      chart.children[i].focus({preventScroll:true});
    };
    chart.append(button);
  });
}

function row(container,label,value) {
  const line = element("div",undefined,"row");
  line.append(element("span",label),element("b",value));
  container.append(line);
}

function renderOrigins() {
  $("sources").replaceChildren();
  $("screens").replaceChildren();
  const total = summary.site.visits;
  for (const [id,label] of Object.entries(data.sources).sort(([a],[b]) => (summary.sources[b] || 0)-(summary.sources[a] || 0))) {
    const value = summary.sources[id] || 0;
    row($("sources"),label,number(value) + " · " + percent(value,total));
    const bar = element("progress");
    bar.max = total || 1;
    bar.value = value;
    bar.setAttribute("aria-label",label);
    $("sources").append(bar);
  }
  for (const [id,label] of Object.entries(data.screens)) {
    const info = element("div");
    const n = summary.screens[id] || 0;
    info.title = number(n) + " visites";
    info.append(element("strong",percent(n,total)),label);
    $("screens").append(info);
  }
}

function renderPages() {
  const filter = $("filter").value;
  const sort = $("sort").value;
  $("pages").replaceChildren();
  for (const [id,counts] of Object.entries(summary.pages).sort((a,b) => b[1][sort]-a[1][sort])) {
    const tr = element("tr");
    if (filter === id) tr.className = "active";
    const cell = element("td");
    const link = element("button",data.pages[id][1]);
    link.onclick = () => {
      $("filter").value = id;
      renderPages();
      $("filter").focus({preventScroll:true});
      $("details").scrollIntoView({block:"start"});
    };
    cell.append(link);
    tr.append(cell,...Object.keys(labels).map(key => element("td",number(counts[key]))));
    $("pages").append(tr);
  }

  const details = $("actions");
  details.replaceChildren();
  const {actions,clicks} = summary.pages[filter] || summary.site;
  details.append(element("h3",number(clicks) + " clic" + (clicks === 1 ? "" : "s") + " au total"));
  for (const [key,label] of Object.entries(data.actions)) {
    if (!filter || actions[key]) row(details,label,number(actions[key] || 0));
  }
  const navigation = Object.keys(actions).filter(key => key.startsWith("nav:"));
  if (navigation.length) details.append(element("h3","Liens vers d’autres pages"));
  for (const key of navigation.sort((a,b) => actions[b]-actions[a])) {
    row(details,data.pages[key.slice(4)][1],number(actions[key]));
  }
}

function render() {
  const {today,month,first} = data;
  const last = monthOf(today);
  const prev = adjacent(month,-1);
  const until = month === last ? today : endOf(month);
  const partial = until < endOf(month);
  const prevEnd = partial ? [prev + until.slice(-3),endOf(prev)].sort()[0] : endOf(prev);
  const yesterday = day && shift(month,0,Number(day.slice(-2))-1);
  summary = day ? aggregate(day,day,true) : aggregate(month+"-01",until,false);
  const previous = day ? aggregate(yesterday,yesterday,true) : aggregate(prev+"-01",prevEnd,false);
  const describe = (m,end) => end === endOf(m) ? monthLabel(m)
    : (end.endsWith("-01") ? "1ᵉʳ " + monthLabel(m) : "1ᵉʳ – " + dayLabel(end) + " " + m.slice(0,4));
  period = day || month;
  $("period").textContent = (day ? dayLabel(day) + " " + day.slice(0,4) : describe(month,until)) +
    (previous.site.views ? "  ·  Comparaison avec " + (day ? dayLabel(yesterday) : describe(prev,prevEnd)) : "");
  $("prev").disabled = month === first;
  $("next").disabled = month === last;
  $("today").setAttribute("aria-pressed",day === today);
  const notice = window.DEMO ? "Démonstration · Tous les chiffres sont fictifs." :
    !data.enabled ? "La collecte est désactivée." :
    !summary.site.views && !summary.site.clicks ? "Aucune donnée enregistrée sur cette période." : "";
  $("notice").textContent = notice;
  $("notice").hidden = !notice;
  const series = dailySeries(month);
  renderCards(previous,series);
  renderChart(series,prev >= first && data.rows.some(([date]) => monthOf(date) === prev) ? dailySeries(prev) : []);
  renderOrigins();
  renderPages();
}

async function load(month, selected) {
  if (loading) return;
  loading = true;
  $("month").disabled = true;
  $("csv").disabled = true;
  try {
    if (window.DEMO) {
      data = {...window.DEMO,month:month || monthOf(window.DEMO.today)};
    } else {
      const result = await fetch("/report.php" + (month ? "?month=" + month : ""));
      if (result.status === 401) {
        $("report").hidden = true;
        return location.reload();
      }
      if (!result.ok) throw new Error();
      data = await result.json();
    }
    day = selected === "today" ? data.today : selected;
    $("month").replaceChildren();
    for (let m = monthOf(data.today); m >= data.first; m = adjacent(m,-1)) {
      $("month").add(new Option(monthLabel(m),m));
    }
    $("month").value = data.month;
    if (!$("filter").length) {
      $("filter").add(new Option("Toutes les pages",""));
      for (const [id,[,label]] of Object.entries(data.pages)) $("filter").add(new Option(label,id));
    }
    render();
    $("report").hidden = false;
    $("csv").disabled = false;
  } catch {
    $("report").hidden = true;
    $("notice").hidden = false;
    $("notice").textContent = "Statistiques indisponibles. ";
    const retry = element("button","Réessayer");
    retry.onclick = () => load(month,selected);
    $("notice").append(retry);
  } finally {
    loading = false;
    $("month").disabled = false;
  }
}

function download() {
  const names = {...data.actions};
  for (const [id,[,label]] of Object.entries(data.pages)) names["nav:"+id] = "Vers " + label;
  const line = (name,stats) => [period,name,...Object.keys(labels).map(k => stats[k]),...Object.keys(names).map(k => stats.actions[k] || 0)];
  const rows = [["Période","Page",...Object.values(labels),...Object.values(names)],line("Tout le site",summary.site)];
  for (const [id,stats] of Object.entries(summary.pages)) rows.push(line(data.pages[id][1],stats));
  const csv = rows.map(row => row.map(v => '"' + String(v).replaceAll('"','""') + '"').join(";")).join("\r\n");
  const link = element("a");
  link.href = URL.createObjectURL(new Blob(["\ufeff",csv],{type:"text/csv;charset=utf-8"}));
  link.download = (window.DEMO ? "demo-" : "") + "statistiques-" + period + ".csv";
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href),1000);
}

$("today").onclick = () => load(null,"today");
$("month").onchange = e => load(e.target.value);
$("prev").onclick = () => load(adjacent(data.month,-1));
$("next").onclick = () => load(adjacent(data.month,1));
$("reset-day").onclick = () => { day = null; render(); };
$("refresh").onclick = () => load(data.month,day);
$("filter").onchange = $("sort").onchange = renderPages;
$("csv").onclick = download;
if (!window.DEMO) {
  window.addEventListener("pagehide", () => { $("report").hidden = true; });
  window.addEventListener("pageshow", e => { if (e.persisted) location.reload(); });
}
load();
