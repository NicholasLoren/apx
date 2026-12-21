// Interface text in the reader's language (NFR-09): the layout passes the translations of
// App\Support\Strings\ScriptText as window.apxText. Write the English: t('Are you sure?').
export const t = (text) => window.apxText?.[text] ?? text;
