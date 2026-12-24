import type { Settings } from "./types";

export function sectionEnabled(settings: Settings, path: string) {
  switch (path.split("/")[1]) {
    case "cars":
    case "car":
      return settings.enable_vehicles !== "0";
    case "projects":
      return settings.enable_projects !== "0";
    case "properties":
    case "property":
    case "map":
    case "sold":
      return settings.enable_properties !== "0";
    default:
      return true;
  }
}
