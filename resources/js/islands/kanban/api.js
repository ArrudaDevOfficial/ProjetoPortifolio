import axios from 'axios';

export function moveTask(taskId, columnId, position) {
    return axios.patch(`/tasks/${taskId}/move`, { column_id: columnId, position });
}

export function quickCreateTask(payload) {
    return axios.post('/tasks/quick', payload);
}

export function getChecklist(taskId) {
    return axios.get(`/tasks/${taskId}/checklist`);
}

export function addChecklistItem(taskId, description) {
    return axios.post(`/tasks/${taskId}/checklist`, { description });
}

export function updateChecklistItem(itemId, payload) {
    return axios.patch(`/tasks/checklist/${itemId}`, payload);
}

export function deleteChecklistItem(itemId) {
    return axios.delete(`/tasks/checklist/${itemId}`);
}

export function createColumn({ projectId, boardId }, title, color) {
    return axios.post('/tasks/columns', { project_id: projectId, board_id: boardId, title, color });
}

export function renameColumn(columnId, title, color) {
    return axios.patch(`/tasks/columns/${columnId}`, { title, color });
}

export function deleteColumn(columnId) {
    return axios.delete(`/tasks/columns/${columnId}`);
}

export function toggleTaskApproval(taskId) {
    return axios.patch(`/tasks/${taskId}/approve`);
}

export function updateTaskDetails(taskId, payload) {
    return axios.patch(`/tasks/${taskId}/details`, payload);
}
