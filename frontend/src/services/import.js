import http from './http'

// Triggers the import pipeline; returns { summary, rows }.
export const runImport = () => http.post('/import').then((r) => r.data)
