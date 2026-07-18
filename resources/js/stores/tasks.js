import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';

export const useTaskStore = defineStore('tasks', () => {
    const tasks = ref([]);
    const currentTask = ref(null);
    const loading = ref(false);

    async function fetchTasks(projectId, params = {}) {
        loading.value = true;
        try {
            const response = await api.get(`/projects/${projectId}/tasks`, { params });
            tasks.value = response.data.data;
            return response.data;
        } finally {
            loading.value = false;
        }
    }

    async function fetchTask(taskId) {
        loading.value = true;
        try {
            const response = await api.get(`/tasks/${taskId}`);
            currentTask.value = response.data.data;
            return response.data.data;
        } finally {
            loading.value = false;
        }
    }

    async function createTask(projectId, data) {
        const response = await api.post(`/projects/${projectId}/tasks`, data);
        tasks.value.push(response.data.data);
        return response.data.data;
    }

    async function updateTask(taskId, data) {
        const response = await api.put(`/tasks/${taskId}`, data);
        const updated = response.data.data;

        const index = tasks.value.findIndex(t => t.id === taskId);
        if (index !== -1) tasks.value[index] = updated;
        if (currentTask.value?.id === taskId) currentTask.value = updated;

        return updated;
    }

    async function deleteTask(taskId) {
        await api.delete(`/tasks/${taskId}`);
        tasks.value = tasks.value.filter(t => t.id !== taskId);
        if (currentTask.value?.id === taskId) currentTask.value = null;
    }

    async function updatePositions(projectId, tasksData) {
        await api.post(`/projects/${projectId}/tasks/positions`, { tasks: tasksData });
    }

    async function addComment(taskId, data) {
        const response = await api.post(`/tasks/${taskId}/comments`, data);
        if (currentTask.value?.id === taskId) {
            currentTask.value.comments = currentTask.value.comments || [];
            currentTask.value.comments.push(response.data.data);
        }
        return response.data.data;
    }

    async function deleteComment(taskId, commentId) {
        await api.delete(`/tasks/${taskId}/comments/${commentId}`);
        if (currentTask.value?.id === taskId) {
            currentTask.value.comments = currentTask.value.comments.filter(c => c.id !== commentId);
        }
    }

    // Sprints
    const sprints = ref([]);
    async function fetchSprints(projectId) {
        const response = await api.get(`/projects/${projectId}/sprints`);
        sprints.value = response.data.data;
        return response.data.data;
    }
    async function createSprint(projectId, data) {
        const response = await api.post(`/projects/${projectId}/sprints`, data);
        sprints.value.push(response.data.data);
        return response.data.data;
    }
    async function updateSprint(projectId, sprintId, data) {
        const response = await api.put(`/projects/${projectId}/sprints/${sprintId}`, data);
        const updated = response.data.data;
        const index = sprints.value.findIndex(s => s.id === sprintId);
        if (index !== -1) sprints.value[index] = updated;
        return updated;
    }
    async function deleteSprint(projectId, sprintId) {
        await api.delete(`/projects/${projectId}/sprints/${sprintId}`);
        sprints.value = sprints.value.filter(s => s.id !== sprintId);
    }

    // Attachments
    async function uploadAttachments(taskId, formData) {
        const response = await api.post(`/tasks/${taskId}/attachments`, formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        });
        return response.data.data;
    }
    async function deleteAttachment(taskId, attachmentId) {
        await api.delete(`/tasks/${taskId}/attachments/${attachmentId}`);
    }

    // Time Logs
    async function fetchTimeLogs(taskId) {
        const response = await api.get(`/tasks/${taskId}/time-logs`);
        return response.data.data;
    }
    async function logTime(taskId, data) {
        const response = await api.post(`/tasks/${taskId}/time-logs`, data);
        return response.data.data;
    }
    async function startTimer(taskId) {
        const response = await api.post(`/tasks/${taskId}/time-logs/start`);
        return response.data.data;
    }
    async function stopTimer(taskId, data) {
        const response = await api.post(`/tasks/${taskId}/time-logs/stop`, data);
        return response.data.data;
    }
    async function deleteTimeLog(taskId, logId) {
        await api.delete(`/tasks/${taskId}/time-logs/${logId}`);
    }

    // Activities
    async function fetchProjectActivities(projectId) {
        const response = await api.get(`/projects/${projectId}/activities`);
        return response.data;
    }
    async function fetchTaskActivities(taskId) {
        const response = await api.get(`/tasks/${taskId}/activities`);
        return response.data.data;
    }

    // Checklist
    async function fetchChecklistItems(taskId) {
        const response = await api.get(`/tasks/${taskId}/checklist-items`);
        return response.data.data;
    }
    async function createChecklistItem(taskId, data) {
        const response = await api.post(`/tasks/${taskId}/checklist-items`, data);
        return response.data.data;
    }
    async function updateChecklistItem(taskId, itemId, data) {
        const response = await api.put(`/tasks/${taskId}/checklist-items/${itemId}`, data);
        return response.data.data;
    }
    async function deleteChecklistItem(taskId, itemId) {
        await api.delete(`/tasks/${taskId}/checklist-items/${itemId}`);
    }

    // Dependencies
    async function addDependency(taskId, dependsOnTaskId) {
        const response = await api.post(`/tasks/${taskId}/dependencies`, { depends_on_task_id: dependsOnTaskId });
        return response.data.data;
    }
    async function removeDependency(taskId, dependencyId) {
        const response = await api.delete(`/tasks/${taskId}/dependencies/${dependencyId}`);
        return response.data.data;
    }

    // Watchers
    async function toggleWatch(taskId) {
        const response = await api.post(`/tasks/${taskId}/watch`);
        return response.data;
    }

    // Custom Fields
    async function saveCustomFieldValues(taskId, values) {
        const response = await api.post(`/tasks/${taskId}/custom-fields`, { values });
        return response.data.data;
    }

    return {
        tasks,
        currentTask,
        loading,
        sprints,
        fetchTasks,
        fetchTask,
        createTask,
        updateTask,
        deleteTask,
        updatePositions,
        addComment,
        deleteComment,
        fetchSprints,
        createSprint,
        updateSprint,
        deleteSprint,
        uploadAttachments,
        deleteAttachment,
        fetchTimeLogs,
        logTime,
        startTimer,
        stopTimer,
        deleteTimeLog,
        fetchProjectActivities,
        fetchTaskActivities,
        fetchChecklistItems,
        createChecklistItem,
        updateChecklistItem,
        deleteChecklistItem,
        addDependency,
        removeDependency,
        toggleWatch,
        saveCustomFieldValues,
    };
});
