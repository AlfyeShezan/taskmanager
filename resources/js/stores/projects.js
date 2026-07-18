import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';

export const useProjectStore = defineStore('projects', () => {
    const projects = ref([]);
    const currentProject = ref(null);
    const loading = ref(false);
    const pagination = ref({});

    async function fetchProjects(params = {}) {
        loading.value = true;
        try {
            const response = await api.get('/projects', { params });
            projects.value = response.data.data;
            pagination.value = response.data.meta;
            return response.data;
        } finally {
            loading.value = false;
        }
    }

    async function fetchProject(id) {
        loading.value = true;
        try {
            const response = await api.get(`/projects/${id}`);
            currentProject.value = response.data.data;
            return response.data.data;
        } finally {
            loading.value = false;
        }
    }

    async function createProject(data) {
        const response = await api.post('/projects', data);
        projects.value.unshift(response.data.data);
        return response.data.data;
    }

    async function updateProject(id, data) {
        const response = await api.put(`/projects/${id}`, data);
        const updated = response.data.data;

        const index = projects.value.findIndex(p => p.id === id);
        if (index !== -1) projects.value[index] = updated;
        if (currentProject.value?.id === id) currentProject.value = updated;

        return updated;
    }

    async function deleteProject(id) {
        await api.delete(`/projects/${id}`);
        projects.value = projects.value.filter(p => p.id !== id);
        if (currentProject.value?.id === id) currentProject.value = null;
    }

    async function fetchKanban(projectId) {
        const response = await api.get(`/projects/${projectId}/kanban`);
        return response.data.data;
    }

    async function addMember(projectId, data) {
        const response = await api.post(`/projects/${projectId}/members`, data);
        return response.data;
    }

    async function removeMember(projectId, userId) {
        await api.delete(`/projects/${projectId}/members/${userId}`);
    }

    async function updateProjectTaskPositions(projectId, tasks) {
        await api.post(`/projects/${projectId}/tasks/positions`, { tasks });
    }

    async function fetchProjectAnalytics(projectId, params = {}) {
        const response = await api.get(`/projects/${projectId}/analytics`, { params });
        return response.data.data;
    }

    async function createCustomField(projectId, fieldData) {
        const response = await api.post(`/projects/${projectId}/custom-fields`, fieldData);
        return response.data.data;
    }

    async function deleteCustomField(projectId, fieldId) {
        await api.delete(`/projects/${projectId}/custom-fields/${fieldId}`);
    }

    return {
        projects,
        currentProject,
        loading,
        pagination,
        fetchProjects,
        fetchProject,
        createProject,
        updateProject,
        deleteProject,
        fetchKanban,
        addMember,
        removeMember,
        updateProjectTaskPositions,
        fetchProjectAnalytics,
        createCustomField,
        deleteCustomField,
    };
});
