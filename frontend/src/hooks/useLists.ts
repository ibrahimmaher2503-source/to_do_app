import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { listsApi } from '../services/api';
import type { TodoList } from '../types';

export function useLists() {
  return useQuery({
    queryKey: ['lists'],
    queryFn: () => listsApi.getAll().then((r) => r.data.data as TodoList[]),
  });
}

export function useList(id: number) {
  return useQuery({
    queryKey: ['lists', id],
    queryFn: () => listsApi.get(id).then((r) => r.data.data),
    enabled: !!id,
  });
}

export function useCreateList() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (data: { title: string; description?: string; is_shared?: boolean }) =>
      listsApi.create(data),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['lists'] }),
  });
}

export function useUpdateList() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ id, ...data }: { id: number; title?: string; description?: string }) =>
      listsApi.update(id, data),
    onSuccess: (_, vars) => {
      qc.invalidateQueries({ queryKey: ['lists'] });
      qc.invalidateQueries({ queryKey: ['lists', vars.id] });
    },
  });
}

export function useDeleteList() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => listsApi.delete(id),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['lists'] }),
  });
}
