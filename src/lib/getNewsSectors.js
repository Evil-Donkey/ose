import fetchAPI from "./api";

const NEWS_SECTORS_QUERY = `
  query NewsSectors {
    newsSectors {
      nodes {
        id
        name
        slug
      }
    }
  }
`;

export default async function getNewsSectors() {
  const data = await fetchAPI(NEWS_SECTORS_QUERY);
  return data?.newsSectors?.nodes || [];
}
