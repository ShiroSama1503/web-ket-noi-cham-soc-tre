import { redirect } from "next/navigation";

/** 05 §7.10 — route cũ gộp vào tab "Ngày nghỉ". */
export default function BlockedTimesRedirect() {
  redirect("/caregiver/calendar?tab=nghi");
}
