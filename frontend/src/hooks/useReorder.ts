import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { tasksApi } from '../services/api';
import type { ConflictResponse } from '../types';
import type { AxiosError } from 'axios';

export function useReorder(listId: number) {
  const qc = useQueryClient();
  const [conflictData, setConflictData] = useState<ConflictResponse | null>(null);

  const mutation = useMutation({
    mutationFn: (data: { ordered_task_ids: number[]; order_version: number }) =>
      tasksApi.reorder(listId, data),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['lists', listId, 'tasks'] });
      qc.invalidateQueries({ queryKey: ['lists', listId] });
    },
    onError: (error: AxiosError<ConflictResponse>) => {
      if (error.response?.status === 409 && error.response.data) {
        setConflictData(error.response.data);
        qc.invalidateQueries({ queryKey: ['lists', listId, 'tasks'] });
        qc.invalidateQueries({ queryKey: ['lists', listId] });
      }
    },
  });

  const dismissConflict = () => setConflictData(null);

  return { ...mutation, conflictData, dismissConflict };
}
