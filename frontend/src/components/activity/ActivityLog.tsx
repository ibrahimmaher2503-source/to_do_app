import { useActivity } from '../../hooks/useActivity';
import { formatDateTime } from '../../lib/utils';

interface Props {
  listId: number;
}

const eventLabels: Record<string, string> = {
  list_created: 'created this list',
  collaborator_added: 'added a collaborator',
  collaborator_removed: 'removed a collaborator',
  task_created: 'created a task',
  task_updated: 'updated a task',
  task_completed: 'completed a task',
  task_deleted: 'deleted a task',
  task_reorder_initiated: 'started reordering tasks',
  task_reorder_committed: 'reordered tasks',
  task_reorder_failed: 'reorder failed (conflict)',
};

export default function ActivityLog({ listId }: Props) {
  const { data: logs, isLoading } = useActivity(listId);

  if (isLoading) return <div className="text-sm text-gray-400">Loading activity...</div>;

  if (!logs || logs.length === 0) {
    return <p className="text-sm text-gray-400">No activity yet.</p>;
  }

  return (
    <div className="space-y-3">
      <h3 className="text-sm font-medium text-gray-700">Activity</h3>
      <div className="space-y-2 max-h-80 overflow-y-auto">
        {logs.map((log) => (
          <div key={log.id} className="flex gap-3 text-sm">
            <div className="w-2 h-2 rounded-full bg-gray-300 mt-1.5 shrink-0" />
            <div>
              <span className="font-medium text-gray-800">{log.user?.name}</span>{' '}
              <span className="text-gray-600">{eventLabels[log.event_type] || log.event_type}</span>
              <p className="text-xs text-gray-400">{formatDateTime(log.created_at)}</p>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
