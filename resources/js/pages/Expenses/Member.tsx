import ExpenseIndex from './ExpenseIndex';
export default function Member(props: any) {
    return <ExpenseIndex {...props} type="member" titleKey="expenses.member" />;
}
