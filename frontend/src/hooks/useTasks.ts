import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { tasksApi } from '../services/api';
import type { Task } from '../types';

export function useTasks(listId: number) {
  return useQuery({
    queryKey: ['lists', listId, 'tasks'],
    queryFn: () => tasksApi.getAll(listId).then((r) => r.data.data as Task[]),
    enabled: !!listId,
  });
}

export function useCreateTask(listId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (data: Partial<Task>) => tasksApi.create(listId, data),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId, 'tasks'] });
      qc.invalidateQueries({ queryKey: ['lists', listId] });
    },
  });
}

export function useUpdateTask(listId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ taskId, ...data }: Partial<Task> & { taskId: number }) =>
      tasksApi.update(listId, taskId, data),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId, 'tasks'] });
      qc.invalidateQueries({ queryKey: ['lists', listId] });
    },
  });
}

export function useDeleteTask(listId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (taskId: number) => tasksApi.delete(listId, taskId),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId, 'tasks'] });
      qc.invalidateQueries({ queryKey: ['lists', listId] });
    },
  });
}
