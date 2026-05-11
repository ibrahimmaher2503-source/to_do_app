import type { ListMember } from '../../types';
import { useAuth } from '../../context/AuthContext';
import { useRemoveMember } from '../../hooks/useMembers';
import { getInitials } from '../../lib/utils';

interface Props {
  listId: number;
  members: ListMember[];
  ownerId: number;
}

export default function MemberList({ listId, members, ownerId }: Props) {
  const { user } = useAuth();
  const removeMember = useRemoveMember(listId);
  const isOwner = user?.id === ownerId;

  return (
    <div className="space-y-2">
      <h3 className="text-sm font-medium text-gray-700">Members ({members.length}/3)</h3>
      {members.map((m) => (
        <div key={m.id} className="flex items-center gap-3 py-1">
          <div className="w-8 h-8 rounded-full bg-indigo-500 text-white text-xs flex items-center justify-center font-medium">
            {getInitials(m.user?.name || '?')}
          </div>
          <div className="flex-1 min-w-0">
            <p className="text-sm font-medium text-gray-900 truncate">
              {m.user?.name}{' '}
              {m.role === 'owner' && <span className="text-xs text-gray-400">(owner)</span>}
            </p>
            <p className="text-xs text-gray-500 truncate">{m.user?.email}</p>
          </div>
          {isOwner && m.role !== 'owner' && (
            <button
              onClick={() => removeMember.mutate(m.user_id)}
              className="text-xs text-red-500 hover:text-red-700"
            >
              Remove
            </button>
          )}
        </div>
      ))}
    </div>
  );
}
