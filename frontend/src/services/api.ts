import axios from 'axios';
import type { AuthResponse, ReorderPayload, Task, TodoList } from '../types';

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('auth_user');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  },
);

export default api;

export const authApi = {
  register: (data: { name: string; email: string; password: string; password_confirmation: string }) =>
    api.post<AuthResponse>('/register', data),
  login: (data: { email: string; password: string }) =>
    api.post<AuthResponse>('/login', data),
  logout: () => api.post('/logout'),
  getUser: () => api.get('/user'),
};

export const listsApi = {
  getAll: () => api.get('/lists'),
  get: (id: number) => api.get<{ data: TodoList }>(`/lists/${id}`),
  create: (data: { title: string; description?: string; is_shared?: boolean }) =>
    api.post('/lists', data),
  update: (id: number, data: Partial<{ title: string; description: string; is_shared: boolean }>) =>
    api.put(`/lists/${id}`, data),
  delete: (id: number) => api.delete(`/lists/${id}`),
};

export const tasksApi = {
  getAll: (listId: number) => api.get(`/lists/${listId}/tasks`),
  create: (listId: number, data: Partial<Task>) =>
    api.post(`/lists/${listId}/tasks`, data),
  update: (listId: number, taskId: number, data: Partial<Task>) =>
    api.put(`/lists/${listId}/tasks/${taskId}`, data),
  delete: (listId: number, taskId: number) =>
    api.delete(`/lists/${listId}/tasks/${taskId}`),
  reorder: (listId: number, data: ReorderPayload) =>
    api.post(`/lists/${listId}/tasks/reorder`, data),
};

export const membersApi = {
  getAll: (listId: number) => api.get(`/lists/${listId}/members`),
  add: (listId: number, email: string) =>
    api.post(`/lists/${listId}/members`, { email }),
  remove: (listId: number, userId: number) =>
    api.delete(`/lists/${listId}/members/${userId}`),
};

export const notificationsApi = {
  getAll: () => api.get('/notifications'),
  getUnreadCount: () => api.get<{ count: number }>('/notifications/unread-count'),
  markAsRead: (id: string) => api.put(`/notifications/${id}/read`),
};

export const activityApi = {
  getAll: (listId: number) => api.get(`/lists/${listId}/activity`),
};
