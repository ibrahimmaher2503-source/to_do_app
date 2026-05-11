import { useMutation, useQueryClient } from '@tanstack/react-query';
import { membersApi } from '../services/api';

export function useAddMember(listId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (email: string) => membersApi.add(listId, email),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId] });
      qc.invalidateQueries({ queryKey: ['lists'] });
    },
  });
}

export function useRemoveMember(listId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (userId: number) => membersApi.remove(listId, userId),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId] });
      qc.invalidateQueries({ queryKey: ['lists'] });
    },
  });
}
