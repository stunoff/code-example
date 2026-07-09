<script setup lang="ts">
import { ref } from 'vue';
import {
    UiModal,
    UiFlexContainer,
    UiText,
    UiInputBase,
} from '@shared/kit';
import { SeoApi } from '@seo/shared/SeoApi';
import { useToast } from '@shared/composables/useToast';
import { useSeoMetrika } from '@seo/composables/useSeoMetrika';

interface IProps {
    keywords: string[];
    reportHash: string;
}

const emits = defineEmits(['on-fail', 'close']);

const props = defineProps<IProps>();

const { showError } = useToast();
const {sendSeoMetrika} = useSeoMetrika();

const inputValue = ref('');
const inputError = ref(false);
const isCreating = ref(false);

function extractSku(url) {
    const matches = url.match(/\d{6,}/g);
    return matches ? matches[0] : null;
}

async function createProject(value: string) {
    sendSeoMetrika({click_description_generator: 'start_monitoring '})
    if (!value) {
        inputError.value = true;
        return;
    }
    isCreating.value = true;
    try {
        const { data: { projectId, projectName } } = await SeoApi.keywords.generatorCreateProject(props.reportHash, extractSku(value));
        const name = encodeURIComponent(projectName);
        window.open(`/seo/position-tracking/project/${projectId}?name=${name}`);
        emits('close');
    } catch (error) {
        showError(error);
        emits('on-fail');
    }
    isCreating.value = false;
}

const onCancel = () => {
    sendSeoMetrika({click_description_generator: 'cancel_monitoring '});
    emits('close')
}
</script>

<template>
    <ui-modal
        modal-type="small"
        accept-button-text="Начать отслеживать"
        :is-accept-button-loading="isCreating"
        :is-accept-button-disabled="!inputValue"
        @close="onCancel"
        @cancel="onCancel"
        @apply="createProject(inputValue)"
    >
        <template #header>
            <img :class="$style.modalImg" src="/public/images/seo/illustartion.png" alt="seo modal illustration">
        </template>
        <ui-flex-container direction="col" gap="g8">
            <ui-text appearance="header-lg">
                Меняешь описание? Отслеживай позиции карточки
            </ui-text>
            <ul :class="$style.list">
                <li>
                    <ui-text>
                        Определи, по
                        <ui-text appearance="body-md-medium">
                            каким фразам
                        </ui-text> карточка
                        <ui-text appearance="body-md-medium">
                            быстрее появится в выдаче.
                        </ui-text>
                    </ui-text>
                </li>
                <li>
                    <ui-text>
                        Используй эти фразы для <ui-text appearance="body-md-medium">
                            продвижения.
                        </ui-text>
                    </ui-text>
                </li>
                <li>
                    <ui-text>
                        Отслеживай, как <ui-text appearance="body-md-medium">
                            рекламные ставки влияют на позицию.
                        </ui-text>
                    </ui-text>
                </li>
            </ul>
            <ui-input-base
                v-model="inputValue"
                :class="$style.input"
                :include-float="false"
                label="Товар, для которого создавалось описание"
                placeholder="Введи SKU или ссылку на товар"
            />
        </ui-flex-container>
    </ui-modal>
</template>

<style module>
.modalImg {
    width: 100%;
}
.list {
    display: flex;
    flex-direction: column;
    padding-left: 16px;
}
.input {
    margin-top: 12px;
}
</style>
