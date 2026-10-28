import { redirect } from "next/navigation";

export default function CaregiverRequestsRedirect() {
  redirect("/caregiver/bookings");
}
