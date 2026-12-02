/* Blokbay Crypto Donations: "Crypto donate button" element of the Shopping Experiences and list in Orders > Crypto donations. */

const { Component, Module, Mixin } = Shopware;

function blokbayApi() {
    const client = Shopware.Application.getContainer('init').httpClient;
    const headers = () => ({ Authorization: `Bearer ${Shopware.Service('loginService').getToken()}`, 'Content-Type': 'application/json' });
    return { get: (url) => client.get(url, { headers: headers() }).then((r) => r.data) };
}

const INPUT = 'width: 100%; padding: 8px 10px; border: 1px solid #d1d9e0; border-radius: 4px; font-size: 14px; box-sizing: border-box';
const FIELDS = ['title', 'amounts', 'currency', 'allowCustom', 'min', 'max', 'purpose', 'button', 'askEmail', 'thanks'];
const CURRENCIES = ['USD', 'EUR', 'GBP', 'CHF', 'JPY', 'CAD', 'AUD', 'SGD', 'HKD', 'AED'];
const defaultConfig = {};
FIELDS.forEach((k) => { defaultConfig[k] = { source: 'static', value: '' }; });

Component.register('sw-cms-el-blokbay-donate', {
    template: `
<div class="sw-cms-el-blokbay-donate" style="padding: 16px; border: 1px dashed #b9c4cf; border-radius: 6px; background: #fff">
    <strong style="font-size: 16px">{{ element.config.title.value || $t('blokbay-donations.cms.name') }}</strong>
    <div style="display: flex; gap: 6px; flex-wrap: wrap; margin: 10px 0">
        <span v-for="a in amounts" :key="a" style="border: 1px solid #189eff; color: #189eff; border-radius: 4px; padding: 4px 10px">{{ a }}</span>
    </div>
    <span style="display: inline-block; background: #189eff; color: #fff; border-radius: 4px; padding: 6px 14px">{{ element.config.button.value || $t('blokbay-donations.cms.name') }}</span>
</div>`,
    mixins: [Mixin.getByName('cms-element')],
    computed: {
        amounts() {
            const v = String(this.element.config.amounts.value || '10,25,50,100');
            return v.split(',').map((s) => s.trim()).filter(Boolean).slice(0, 8);
        },
    },
    created() {
        this.initElementConfig('blokbay-donate');
    },
});

Component.register('sw-cms-el-config-blokbay-donate', {
    template: `
<div class="sw-cms-el-config-blokbay-donate">
    <p style="color: #52667a; font-size: 13px; margin-bottom: 12px">{{ $t('blokbay-donations.cms.defaults') }}</p>
    <div v-for="f in textFields" :key="f.key" style="margin-bottom: 12px">
        <label style="font-weight: 600; display: block; margin-bottom: 4px">{{ $t(f.label) }}</label>
        <textarea v-if="f.area" v-model="element.config[f.key].value" rows="3" :style="input"></textarea>
        <input v-else v-model="element.config[f.key].value" type="text" :style="input">
        <small v-if="f.help" style="color: #52667a">{{ $t(f.help) }}</small>
    </div>
    <div style="margin-bottom: 12px">
        <label style="font-weight: 600; display: block; margin-bottom: 4px">{{ $t('blokbay-donations.cms.currency') }}</label>
        <select v-model="element.config.currency.value" :style="input">
            <option value="">-</option>
            <option v-for="c in currencies" :key="c" :value="c">{{ c }}</option>
        </select>
    </div>
    <div v-for="f in boolFields" :key="f.key" style="margin-bottom: 12px">
        <label style="font-weight: 600; display: block; margin-bottom: 4px">{{ $t(f.label) }}</label>
        <select v-model="element.config[f.key].value" :style="input">
            <option value="">-</option>
            <option value="1">&#10003;</option>
            <option value="0">&#10007;</option>
        </select>
    </div>
</div>`,
    mixins: [Mixin.getByName('cms-element')],
    data() {
        return {
            input: INPUT,
            currencies: CURRENCIES,
            textFields: [
                { key: 'title', label: 'blokbay-donations.cms.title' },
                { key: 'amounts', label: 'blokbay-donations.cms.amounts' },
                { key: 'min', label: 'blokbay-donations.cms.min' },
                { key: 'max', label: 'blokbay-donations.cms.max' },
                { key: 'purpose', label: 'blokbay-donations.cms.purpose', help: 'blokbay-donations.cms.purposeHelp' },
                { key: 'button', label: 'blokbay-donations.cms.button' },
                { key: 'thanks', label: 'blokbay-donations.cms.thanks', help: 'blokbay-donations.cms.thanksHelp', area: true },
            ],
            boolFields: [
                { key: 'allowCustom', label: 'blokbay-donations.cms.allowCustom' },
                { key: 'askEmail', label: 'blokbay-donations.cms.askEmail' },
            ],
        };
    },
    created() {
        this.initElementConfig('blokbay-donate');
    },
});

Component.register('sw-cms-el-preview-blokbay-donate', {
    template: `<div style="padding: 10px; text-align: center; font-weight: 600">{{ $t('blokbay-donations.cms.name') }}</div>`,
});

Component.register('sw-cms-block-blokbay-donate', {
    template: `<div class="sw-cms-block-blokbay-donate"><slot name="content"></slot></div>`,
});

Component.register('sw-cms-preview-blokbay-donate', {
    template: `<div style="padding: 12px; text-align: center; background: #fff"><div style="display: flex; gap: 4px; justify-content: center; margin-bottom: 6px"><span style="border: 1px solid #189eff; width: 22px; height: 12px; border-radius: 2px"></span><span style="border: 1px solid #189eff; width: 22px; height: 12px; border-radius: 2px"></span><span style="border: 1px solid #189eff; width: 22px; height: 12px; border-radius: 2px"></span></div><div style="background: #189eff; color: #fff; font-size: 10px; border-radius: 3px; padding: 3px">{{ $t('blokbay-donations.cms.name') }}</div></div>`,
});

Shopware.Service('cmsService').registerCmsElement({
    name: 'blokbay-donate',
    label: 'blokbay-donations.cms.name',
    component: 'sw-cms-el-blokbay-donate',
    configComponent: 'sw-cms-el-config-blokbay-donate',
    previewComponent: 'sw-cms-el-preview-blokbay-donate',
    defaultConfig,
});

Shopware.Service('cmsService').registerCmsBlock({
    name: 'blokbay-donate',
    label: 'blokbay-donations.cms.name',
    category: 'commerce',
    component: 'sw-cms-block-blokbay-donate',
    previewComponent: 'sw-cms-preview-blokbay-donate',
    defaultConfig: { marginBottom: '20px', marginTop: '20px', marginLeft: '20px', marginRight: '20px', sizingMode: 'boxed' },
    slots: { content: 'blokbay-donate' },
});

Component.register('blokbay-donations-list', {
    template: `
<sw-page class="blokbay-donations-list">
    <template #smart-bar-header><h2>{{ $t('blokbay-donations.title') }}</h2></template>
    <template #smart-bar-actions><mt-button variant="secondary" @click="load">{{ $t('blokbay-donations.refresh') }}</mt-button></template>
    <template #content>
        <div style="padding: 24px; max-width: 1200px">
            <mt-card :title="$t('blokbay-donations.title')" :is-loading="loading">
                <p v-if="totalsText" style="margin-bottom: 12px"><strong>{{ $t('blokbay-donations.total') }}:</strong> {{ totalsText }}</p>
                <p v-if="!loading && rows.length === 0">{{ $t('blokbay-donations.empty') }}</p>
                <div v-else style="overflow-x: auto">
                    <table style="width: 100%; border-collapse: collapse; font-size: 14px">
                        <thead>
                            <tr style="text-align: left; border-bottom: 1px solid #d1d9e0">
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.date') }}</th>
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.donation') }}</th>
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.purpose') }}</th>
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.status') }}</th>
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.email') }}</th>
                                <th style="padding: 8px">{{ $t('blokbay-donations.col.transaction') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in rows" :key="row.id" style="border-bottom: 1px solid #eef1f4">
                                <td style="padding: 8px">{{ (row.created_at || '').slice(0, 16) }}</td>
                                <td style="padding: 8px"><strong>{{ row.amount }} {{ row.currency }}</strong></td>
                                <td style="padding: 8px">{{ row.purpose }}</td>
                                <td style="padding: 8px">{{ $t('blokbay-donations.status.' + row.status) }}</td>
                                <td style="padding: 8px">{{ row.email }}</td>
                                <td style="padding: 8px; font-family: monospace; font-size: 12px">{{ row.coin }} {{ row.network }} <span v-if="row.tx" :title="row.tx">{{ row.tx.slice(0, 10) }}...</span></td>
                            </tr>
                        </tbody>
                    </table>
                    <div v-if="total > limit" style="margin-top: 12px; display: flex; gap: 8px; align-items: center">
                        <mt-button size="small" variant="secondary" :disabled="page <= 1" @click="go(page - 1)">&lsaquo;</mt-button>
                        <span>{{ page }} / {{ Math.ceil(total / limit) }}</span>
                        <mt-button size="small" variant="secondary" :disabled="page >= Math.ceil(total / limit)" @click="go(page + 1)">&rsaquo;</mt-button>
                    </div>
                </div>
            </mt-card>
        </div>
    </template>
</sw-page>`,
    data() {
        return { rows: [], total: 0, totals: {}, page: 1, limit: 25, loading: false };
    },
    computed: {
        totalsText() {
            return Object.keys(this.totals || {}).map((c) => `${this.totals[c]} ${c}`).join(', ');
        },
    },
    created() {
        this.load();
    },
    methods: {
        load() {
            this.loading = true;
            blokbayApi().get(`_action/blokbay-donations/list?page=${this.page}&limit=${this.limit}`)
                .then((d) => { this.rows = d.data || []; this.total = d.total || 0; this.totals = d.totals || {}; })
                .finally(() => { this.loading = false; });
        },
        go(p) {
            this.page = p;
            this.load();
        },
    },
});

Module.register('blokbay-donations', {
    type: 'plugin',
    name: 'blokbay-donations',
    title: 'blokbay-donations.title',
    description: 'blokbay-donations.cms.description',
    color: '#A092F0',
    icon: 'regular-heart',
    routes: {
        list: { component: 'blokbay-donations-list', path: 'list', meta: { privilege: 'order.viewer' } },
    },
    navigation: [{
        id: 'blokbay-donations',
        label: 'blokbay-donations.title',
        color: '#A092F0',
        path: 'blokbay.donations.list',
        parent: 'sw-order',
        position: 102,
        privilege: 'order.viewer',
    }],
});
