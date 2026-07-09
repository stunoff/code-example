import { axios } from '@src/utils/axios';
import type {
    SearchTipDTO,
    GetKeywordsPayload,
    IGetKeyWordTraffic,
    ITrendResponse,
    IUniqueWordsXlsxPayload,
    IExportConfig,
    IExportUrlParams,
} from '@seo/shared/SeoTypes';
import type { IUniqueWordsRequestData, IUniqueWordResult } from '@seo/url';

const api = {
    positionTracking: '/url',
    tools: '/url',
    keywords: '/url',
    expanding: '/url',
    suggest: '/url',
    descriptionGenerator: '/url',
    ozonChecker: '/url',
};

export const SeoApi = {
    keywords: {
        delete: ({ projectId, itemId, rowId }) => axios.delete(`${api.positionTracking}/${projectId}/url`, { data: { ids: rowId } }),
        checker: params => {
            const urlParams = new URLSearchParams(params);
            urlParams.delete('keywords');
            return axios.post(`${api.tools}/url${urlParams.size ? `?${urlParams.toString()}` : ''}`, { keywords: params.keywords });
        },
        trends: (params: { d1?: string; d2?: string }) => {
            const paramsDate: { d1?: string; d2?: string } = {};
            if (params.d1) {
                paramsDate.d1 = params.d1;
                paramsDate.d2 = params.d2 ? params.d2 : params.d1;
            }
            return axios.post<ITrendResponse>(`${api.tools}/url/url?${new URLSearchParams(paramsDate).toString()}`, params);
        },
        getKeywords: (payload: GetKeywordsPayload) => axios.post(`${api.descriptionGenerator}/keywords`, payload),
        generatorCreateProject: (uid: string, sku: number | string) => axios.post<{ projectId: number; projectName: string }>(`${api.descriptionGenerator}/url?uid=${uid}&sku=${sku}`),
        cluster: keywords => axios.post(`${api.keywords}/cluster`, keywords),
        serp: (word, params) => axios.get(`${api.keywords}/${word}/serp`, { params }),
        suggest: (word: string) => axios.get<SearchTipDTO>(`${api.suggest}?keyword=${word}`),
        exportExcel: (data: IUniqueWordsXlsxPayload) => axios.post<Blob>(`${api.keywords}/unique-words/report-excel`, { ...data }, { responseType: 'blob' }),
        exportSerpExcel: (urlParams: IExportUrlParams, data: IExportConfig) => axios.post<Blob>(`${api.keywords}/${urlParams.query}/url/export?mp=${urlParams.mp}&d1=${urlParams.period.d1}&d2=${urlParams.period.d2}`, { ...data }, { responseType: 'blob' }),
        getUniqueWords: (data: IUniqueWordsRequestData) => axios.post<IUniqueWordResult[]>(`${api.keywords}/unique-words`, data),
    },
    tools: {
        wbCard: {
            getChecker: params => axios.get(`${api.tools}/url?sku=${params}`),
            postChecker: params => axios.post(`${api.tools}/url`, { item: params.item }),
            getQueries: (sku: number) => axios.get<{ keywords: string[] }>(`${api.tools}/url//${sku}`),
        },
        wbKeyWord: { getKeyWordTraffic: (params: IGetKeyWordTraffic) => axios.post('/url', { ...params }) },
        ozCard: {
            getChecker: params => axios.get(`${api.ozonChecker}/url?sku=${params}`),

            postChecker: params => axios.post(`${api.ozonChecker}/url`, {
                item: params.item,
                seo_text: params.requestSeoText,
            }),
        },
    },
    expanding: {
        createReport: params => axios.post(`${api.expanding}/create-report`, params),
        getResult: (hash, signal) => axios.get(`${api.expanding}/${hash}`, { signal }),
    },
};
