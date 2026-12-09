/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - URL 授权参数工具 / URL Auth Params Utils
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

// 授权参数可能出现在 search 或 hash 中，兼容不同跳转方式
export function getAuthParams() {
  const read = (source) => {
    const params = new URLSearchParams(source.replace(/^[?#]/, ''));
    return {
      app_id: params.get('app_id') || '',
      redirect_uri: params.get('redirect_uri') || '',
      state: params.get('state') || '',
    };
  };

  const fromSearch = read(window.location.search);
  if (fromSearch.app_id && fromSearch.redirect_uri) return fromSearch;

  const hash = window.location.hash || '';
  const queryIndex = hash.indexOf('?');
  if (queryIndex >= 0) return read(hash.slice(queryIndex + 1));

  return fromSearch;
}

export function withAuthParams(path, auth) {
  const params = new URLSearchParams();
  if (auth.app_id) params.set('app_id', auth.app_id);
  if (auth.redirect_uri) params.set('redirect_uri', auth.redirect_uri);
  if (auth.state) params.set('state', auth.state);
  const query = params.toString();
  return query ? `${path}?${query}` : path;
}
