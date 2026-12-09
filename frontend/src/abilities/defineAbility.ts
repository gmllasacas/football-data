import { createMongoAbility, type MongoAbility } from '@casl/ability'
import type { CaslRule } from '@/types/api'

export type AppAbility = MongoAbility<[string, string]>

export const appAbility: AppAbility = createMongoAbility<[string, string]>([])

export function updateAbilityRules(rules: CaslRule[]): void {
  appAbility.update(rules)
}
