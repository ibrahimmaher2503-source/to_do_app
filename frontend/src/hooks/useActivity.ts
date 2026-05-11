import { useQuery } from '@tanstack/react-query';
import { activityApi } from '../services/api';
import type { ActivityLog } from '../types';

export function useActivity(listId: number) {
  return useQuery({
    queryKey: ['lists', listId, 'activity'],
    queryFn: () => activityApi.getAll(listId).then((r) => r.data.data as ActivityLog[]),
    enabled: !!listId,
  });
}
