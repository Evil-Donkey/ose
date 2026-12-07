import { redirect } from "next/navigation";

/** Legacy Stories archive — hub is /news. */
export default async function StoriesPageView() {
  redirect("/news");
}
