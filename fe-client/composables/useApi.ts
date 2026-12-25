export function useApi() {
  const config = useRuntimeConfig();
  const base = (config.public.apiBase as string) || "";
  const { $store: store } = useNuxtApp();

  function api<T = unknown>(path: string, opts: Record<string, unknown> = {}) {
    const token = store.state.token;
    const headers: Record<string, string> = {
      ...(opts.headers as Record<string, string> | undefined),
    };
    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }
    const body = opts.body;
    const isFormData = typeof FormData !== "undefined" && body instanceof FormData;
    if (
      body &&
      !isFormData &&
      typeof body === "string" &&
      !headers["Content-Type"] &&
      !headers["content-type"]
    ) {
      headers["Content-Type"] = "application/json";
    }
    return $fetch<T>(`${base}${path}`, {
      ...opts,
      headers,
    });
  }

  return { api, base };
}
