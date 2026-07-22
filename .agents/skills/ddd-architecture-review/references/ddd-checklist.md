# DDD Review Checklist

## Dependency Rule

- Domain must not depend on Infrastructure.
- Domain must not depend on Presentation.
- Domain should not depend on framework-specific types.
- Application may depend on Domain.
- Infrastructure may depend on Domain/Application abstractions.
- Presentation should call Application, not Infrastructure directly.

## Red Flags

- Controller contains business rules.
- ORM model is used as a Domain Entity without separation.
- Domain imports framework, database, HTTP, or external API packages.
- Repository implementation is injected directly into Domain.
- UseCase is just a pass-through CRUD wrapper.
- Important domain concepts are represented only by string, number, or boolean.
- Domain tests require database or web framework bootstrapping.
- Infrastructure exceptions leak into Domain or Application.

## Good Signs

- Domain model can be tested without framework.
- Use cases express application behavior clearly.
- Repository interfaces and implementations are separated.
- Value Objects protect invariants.
- Controllers are thin.
- Infrastructure is replaceable.