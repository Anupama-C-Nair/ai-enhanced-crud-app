<template>
  <div class="max-w-5xl mx-auto p-6 space-y-6">
    <section class="bg-white shadow rounded-xl p-6">
      <h1 class="text-2xl font-semibold mb-4">AI-powered Record Manager</h1>
      <p class="text-sm text-slate-600 mb-6">Create, update, and delete records while the built-in AI assistant validates your text and suggests an optimized version.</p>

      <div class="grid gap-4 lg:grid-cols-[1fr_1fr]">
        <div class="space-y-4">
          <label class="block text-sm font-medium">Title</label>
          <input v-model="form.title" type="text" class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:outline-none focus:ring-2 focus:ring-slate-500" />
        </div>

        <div class="space-y-4">
          <label class="block text-sm font-medium">Content</label>
          <textarea v-model="form.content" rows="4" class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:outline-none focus:ring-2 focus:ring-slate-500"></textarea>
        </div>
      </div>

      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <button @click="submitForm" class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-5 py-2 text-white transition hover:bg-slate-700">{{ selected ? 'Update Record' : 'Create Record' }}</button>
          <button v-if="selected" @click="resetForm" type="button" class="ml-3 inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-2 text-slate-700 hover:bg-slate-50">Cancel</button>
        </div>

        <div class="text-sm text-slate-500">AI source: <span class="font-semibold">{{ aiSource }}</span></div>
      </div>

      <div v-if="message" class="rounded-lg border px-4 py-3 text-sm" :class="messageClass">{{ message }}</div>

      <div v-if="review.feedback" class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
        <p class="font-medium">AI feedback</p>
        <p class="mt-2 text-slate-700">{{ review.feedback }}</p>
      </div>

      <div v-if="review.optimized" class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
        <p class="font-medium">Optimized content</p>
        <p class="mt-2 text-slate-700 whitespace-pre-line">{{ review.optimized }}</p>
      </div>
    </section>

    <section class="grid gap-4 lg:grid-cols-2">
      <article class="bg-white shadow rounded-xl p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold">Records</h2>
          <span class="text-sm text-slate-500">{{ records.length }} total</span>
        </div>

        <div v-if="records.length === 0" class="text-slate-500">No records yet. Add one to see AI validation in action.</div>

        <ul class="space-y-4">
          <li v-for="record in records" :key="record.id" class="rounded-2xl border border-slate-200 p-4">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h3 class="text-base font-semibold">{{ record.title }}</h3>
                <p class="text-sm text-slate-500">Status: <span :class="{'text-emerald-700': record.status === 'ok', 'text-amber-700': record.status === 'warning', 'text-rose-700': record.status === 'rejected'}">{{ record.status }}</span></p>
              </div>
              <div class="flex gap-2">
                <button @click="editRecord(record)" class="rounded-lg border border-slate-300 px-3 py-1 text-slate-700 hover:bg-slate-100">Edit</button>
                <button @click="deleteRecord(record)" class="rounded-lg border border-rose-300 px-3 py-1 text-rose-700 hover:bg-rose-50">Delete</button>
              </div>
            </div>
            <p class="mt-3 text-sm text-slate-600">{{ record.content }}</p>
            <div class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
              <p class="font-medium">AI optimized</p>
              <p class="mt-1">{{ record.optimized_content }}</p>
            </div>
            <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-600">
              <p class="font-medium">AI feedback</p>
              <p class="mt-1">{{ record.ai_feedback }}</p>
            </div>
          </li>
        </ul>
      </article>

      <article class="bg-white shadow rounded-xl p-6">
        <h2 class="text-lg font-semibold mb-4">How it works</h2>
        <ol class="space-y-3 text-sm text-slate-600">
          <li>1. Enter a title and content.</li>
          <li>2. AI checks the input for quality, consistency, and policy issues.</li>
          <li>3. The server stores both raw and optimized content.</li>
          <li>4. Edit or delete records any time.</li>
        </ol>
      </article>
    </section>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import axios from 'axios';

const records = ref([]);
const selected = ref(null);
const form = reactive({ title: '', content: '' });
const review = reactive({ feedback: '', optimized: '' });
const message = ref('');
const messageType = ref('info');

const aiSource = computed(() => review.source || 'local');
const messageClass = computed(() => {
  if (messageType.value === 'success') return 'border-emerald-200 bg-emerald-50 text-emerald-700';
  if (messageType.value === 'error') return 'border-rose-200 bg-rose-50 text-rose-700';
  return 'border-slate-200 bg-slate-50 text-slate-700';
});

const fetchRecords = async () => {
  try {
    const response = await axios.get('/api/records');
    records.value = response.data;
  } catch (error) {
    message.value = 'Unable to load records. Try again later.';
    messageType.value = 'error';
  }
};

const resetForm = () => {
  selected.value = null;
  form.title = '';
  form.content = '';
  review.feedback = '';
  review.optimized = '';
  review.source = 'local';
  message.value = '';
};

const submitForm = async () => {
  message.value = '';
  messageType.value = 'info';

  try {
    const payload = { title: form.title, content: form.content };
    const response = selected.value
      ? await axios.put(`/api/records/${selected.value.id}`, payload)
      : await axios.post('/api/records', payload);

    review.feedback = response.data.ai.feedback;
    review.optimized = response.data.ai.optimized;
    review.source = response.data.ai.source;

    if (selected.value) {
      const index = records.value.findIndex((item) => item.id === selected.value.id);
      if (index !== -1) records.value[index] = response.data.record;
      message.value = 'Record updated successfully.';
    } else {
      records.value.unshift(response.data.record);
      message.value = 'Record created successfully.';
    }

    selected.value = null;
    form.title = '';
    form.content = '';
    messageType.value = 'success';
    await fetchRecords();
  } catch (error) {
    if (error.response?.data?.feedback) {
      review.feedback = error.response.data.feedback;
      message.value = error.response.data.message || 'AI returned validation warnings.';
      messageType.value = 'error';
    } else {
      message.value = 'Could not save the record. Please check your input.';
      messageType.value = 'error';
    }
  }
};

const editRecord = (record) => {
  selected.value = record;
  form.title = record.title;
  form.content = record.content;
  review.feedback = record.ai_feedback;
  review.optimized = record.optimized_content;
  review.source = 'local';
  message.value = 'Editing record. Submit to apply AI validation again.';
  messageType.value = 'info';
};

const deleteRecord = async (record) => {
  if (!confirm('Delete this record?')) {
    return;
  }

  try {
    await axios.delete(`/api/records/${record.id}`);
    records.value = records.value.filter((item) => item.id !== record.id);
    message.value = 'Record deleted.';
    messageType.value = 'success';
    if (selected.value?.id === record.id) resetForm();
  } catch (error) {
    message.value = 'Unable to delete the record.';
    messageType.value = 'error';
  }
};

onMounted(fetchRecords);
</script>
